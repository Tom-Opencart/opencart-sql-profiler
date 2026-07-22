<?php
class ControllerToolSqlProfiler extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('tool/sql_profiler');

		$this->document->setTitle($this->language->get('heading_title'));

		if (!$this->user->hasPermission('access', 'tool/sql_profiler') && !$this->user->hasPermission('access', 'tool/log')) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->response->redirect($this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true));
			return;
		}

		// Безопасный whitelist параметров URL
		$sort_input = isset($this->request->get['sort']) ? $this->request->get['sort'] : 'desc';
		$mode_input = isset($this->request->get['mode']) ? $this->request->get['mode'] : 'all';

		$sort_direction = in_array($sort_input, array('asc', 'desc'), true) ? $sort_input : 'desc';
		$view_mode = in_array($mode_input, array('all', 'critical'), true) ? $mode_input : 'all';

		$data['breadcrumbs'] = array();

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('text_home'),
			'href' => $this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['breadcrumbs'][] = array(
			'text' => $this->language->get('heading_title'),
			'href' => $this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'], true)
		);

		$data['user_token'] = $this->session->data['user_token'];

		$data['purge_action'] = $this->url->link('tool/sql_profiler/purge', 'user_token=' . $this->session->data['user_token'], true);
		$data['download_log_action'] = $this->url->link('tool/sql_profiler/export', 'user_token=' . $this->session->data['user_token'] . '&mode=log&filter=' . $view_mode, true);
		$data['export_ai_action'] = $this->url->link('tool/sql_profiler/export', 'user_token=' . $this->session->data['user_token'] . '&mode=ai&filter=' . $view_mode, true);

		if (isset($this->session->data['error'])) {
			$data['error_warning'] = $this->session->data['error'];
			unset($this->session->data['error']);
		} else {
			$data['error_warning'] = '';
		}

		if (isset($this->session->data['success'])) {
			$data['success'] = $this->session->data['success'];
			unset($this->session->data['success']);
		} else {
			$data['success'] = '';
		}

		$data['sort_direction'] = $sort_direction;
		$data['view_mode'] = $view_mode;

		$data['url_sort_desc'] = $this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'] . '&sort=desc&mode=' . $view_mode, true);
		$data['url_sort_asc'] = $this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'] . '&sort=asc&mode=' . $view_mode, true);
		$data['url_mode_all'] = $this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'] . '&sort=' . $sort_direction . '&mode=all', true);
		$data['url_mode_critical'] = $this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'] . '&sort=' . $sort_direction . '&mode=critical', true);

		$log_filepath = DIR_LOGS . 'db_profiler.log';
		$profile_entries = array();
		$max_entries_cap = 5000; // Ограничение объёма выгрузки самых СВЕЖИХ записей

		if (file_exists($log_filepath)) {
			clearstatcache(true, $log_filepath);
			$file_size = filesize($log_filepath);

			$configured_max_mb = defined('CONFIG_DB_PROFILER_MAXSIZE') ? (float)CONFIG_DB_PROFILER_MAXSIZE : 5.0;
			$max_size_bytes = $configured_max_mb * 1048576;

			if ($file_size >= $max_size_bytes) { // Предупреждение о предельном размере лога
				$data['error_warning'] = sprintf($this->language->get('error_oversize'), basename($log_filepath), round($file_size / 1024 / 1024, 2) . ' МБ');
			}

			// Использование SplQueue скользящего окна для хранения последних 5000 записей
			$entries_queue = new SplQueue();
			$handle = @fopen($log_filepath, 'r');

			if ($handle) {
				while (($line = fgets($handle)) !== false) {
					$line = trim($line);
					if (empty($line) || $line[0] !== '{') continue;

					$record = json_decode($line, true);
					if (!is_array($record) || !isset($record['duration'])) continue;

					$duration_ms = (float)$record['duration'];

					if ($view_mode == 'critical' && $duration_ms < 100) {
						continue;
					}

					if ($duration_ms >= 100) {
						$severity_class = 'danger';
						$severity_title = $this->language->get('text_level_danger');
					} elseif ($duration_ms >= 50) {
						$severity_class = 'warning';
						$severity_title = $this->language->get('text_level_warning');
					} elseif ($duration_ms >= 20) {
						$severity_class = 'info';
						$severity_title = $this->language->get('text_level_info');
					} else {
						$severity_class = 'success';
						$severity_title = $this->language->get('text_level_success');
					}

					$entries_queue->enqueue(array(
						'request_uri'     => isset($record['uri']) ? $record['uri'] : 'N/A',
						'page_time'       => isset($record['page_time']) ? $record['page_time'] . ' мс' : 'N/A',
						'db_time'         => isset($record['db_time']) ? $record['db_time'] . ' мс' : 'N/A',
						'total_queries'   => isset($record['queries_count']) ? $record['queries_count'] : '0',
						'caller_location' => isset($record['caller']) ? $record['caller'] : 'N/A',
						'duration'        => $duration_ms,
						'sql_statement'   => isset($record['sql']) ? $record['sql'] : '',
						'severity_class'  => $severity_class,
						'severity_title'  => $severity_title
					));

					if ($entries_queue->count() > $max_entries_cap) {
						$entries_queue->dequeue();
					}
				}
				fclose($handle);

				$profile_entries = iterator_to_array($entries_queue, false);
			}

			if ($sort_direction == 'desc') {
				usort($profile_entries, function($a, $b) {
					return $b['duration'] <=> $a['duration'];
				});
			} elseif ($sort_direction == 'asc') {
				usort($profile_entries, function($a, $b) {
					return $a['duration'] <=> $b['duration'];
				});
			}
		}

		$data['entries'] = $profile_entries;

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view('tool/sql_profiler', $data));
	}

	public function export() {
		$this->load->language('tool/sql_profiler');

		if (!$this->user->hasPermission('modify', 'tool/sql_profiler') && !$this->user->hasPermission('modify', 'tool/log')) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->response->redirect($this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'], true));
			return;
		}

		$log_filepath = DIR_LOGS . 'db_profiler.log';
		
		// Whitelist проверка параметров экспорта
		$mode_input = isset($this->request->get['mode']) ? $this->request->get['mode'] : 'log';
		$filter_input = isset($this->request->get['filter']) ? $this->request->get['filter'] : 'all';

		$export_mode = in_array($mode_input, array('log', 'ai'), true) ? $mode_input : 'log';
		$filter_mode = in_array($filter_input, array('all', 'critical'), true) ? $filter_input : 'all';

		if (file_exists($log_filepath) && filesize($log_filepath) > 0) {
			if ($export_mode == 'ai') {
				// Генерация системного промпта для ИИ из JSONL данных
				$ai_prompt = "# 🤖 Запрос на анализ производительности SQL в OpenCart\n\n";
				$ai_prompt .= "Ты — эксперт по оптимизации баз данных MySQL и архитектуре OpenCart 3.x / ocStore.\n";
				$ai_prompt .= "Ниже предоставлен структурированный лог медленных SQL-запросов (с маскированными строковыми литералами).\n\n";
				$ai_prompt .= "### 📋 Твоя задача:\n";
				$ai_prompt .= "Определи наиболее вероятный путь поиска конкретной причины задержки, а не выдавай неподтверждённое готовое исправление.\n\n";
				$ai_prompt .= "### Формат диагностического ответа:\n";
				$ai_prompt .= "Для каждого запроса укажи:\n";
				$ai_prompt .= "1. **Подтверждено логом:** какие факты следуют непосредственно из записи.\n";
				$ai_prompt .= "2. **Вероятная причина:** например, отсутствие индекса, тяжёлый JOIN, повторный запрос, выборка без LIMIT или проблема в вызывающем методе.\n";
				$ai_prompt .= "3. **Файл и метод для проверки:** где в OpenCart искать источник запроса.\n";
				$ai_prompt .= "4. **Следующая проверка:** какой EXPLAIN, фрагмент модели, индекс или дополнительный лог нужно получить.\n";
				$ai_prompt .= "5. **Уровень уверенности:** высокий, средний или низкий — с кратким обоснованием.\n\n";
				$ai_prompt .= "Не выдавай гипотезу за подтверждённый факт и не предлагай выполнять ALTER TABLE или менять код без проверки EXPLAIN и структуры таблиц. Если данных недостаточно, прямо перечисли, чего не хватает для следующего шага.\n\n";
				$ai_prompt .= "=====================================================\n";
				$ai_prompt .= "## 📊 Данные медленных запросов OpenCart (Режим: " . ($filter_mode == 'critical' ? 'Только критические >=100мс' : 'Все запросы') . ")\n";
				$ai_prompt .= "Дата генерации: " . date('Y-m-d H:i:s') . "\n";
				$ai_prompt .= "=====================================================\n\n";

				$query_num = 1;
				$handle = @fopen($log_filepath, 'r');
				if ($handle) {
					while (($line = fgets($handle)) !== false) {
						$line = trim($line);
						if (empty($line) || $line[0] !== '{') continue;

						$record = json_decode($line, true);
						if (!is_array($record) || !isset($record['duration'])) continue;

						$duration_ms = (float)$record['duration'];
						if ($filter_mode == 'critical' && $duration_ms < 100) continue;

						$request_uri = isset($record['uri']) ? $record['uri'] : 'N/A';
						$caller = isset($record['caller']) ? $record['caller'] : 'N/A';
						$page_time = isset($record['page_time']) ? $record['page_time'] . ' мс' : 'N/A';
						$db_time = isset($record['db_time']) ? $record['db_time'] . ' мс' : 'N/A';
						$total_queries = isset($record['queries_count']) ? $record['queries_count'] : '0';
						$sql_text = isset($record['sql']) ? $record['sql'] : '';

						$ai_prompt .= "### 🔴 Запрос #{$query_num} [Длительность: {$duration_ms} мс]\n";
						$ai_prompt .= "- **Страница:** `{$request_uri}`\n";
						$ai_prompt .= "- **Источник в OpenCart:** `{$caller}`\n";
						$ai_prompt .= "- **Контекст страницы:** Время страницы ~{$page_time} | Время БД: {$db_time} | Запросов: {$total_queries}\n\n";
						$ai_prompt .= "```sql\n{$sql_text}\n```\n\n";
						$ai_prompt .= "---\n\n";
						$query_num++;
					}
					fclose($handle);
				}

				if ($query_num === 1) {
					$ai_prompt .= "Запросы для выбранного фильтра не обнаружены.\n";
				}

				$download_name = 'sql_profiler_ai_prompt_' . date('Y-m-d_H-i-s') . '.md';
				$this->response->addheader('Content-Type: text/markdown; charset=utf-8');
				$this->response->addheader('Content-Disposition: attachment; filename="' . $download_name . '"');
				$this->response->setOutput($ai_prompt);
			} else {
				if ($filter_mode == 'critical') {
					$output_buffer = '';
					$handle = @fopen($log_filepath, 'r');
					if ($handle) {
						while (($line = fgets($handle)) !== false) {
							$raw_line = trim($line);
							if (empty($raw_line) || $raw_line[0] !== '{') continue;

							$rec = json_decode($raw_line, true);
							if (is_array($rec) && isset($rec['duration']) && (float)$rec['duration'] >= 100) {
								$output_buffer .= $line;
							}
						}
						fclose($handle);
					}

					$download_name = 'critical_sql_queries_' . date('Y-m-d_H-i-s') . '.log';
					$this->response->addheader('Content-Type: application/octet-stream');
					$this->response->addheader('Content-Disposition: attachment; filename="' . $download_name . '"');
					$this->response->setOutput($output_buffer);
				} else {
					$download_name = 'db_profiler_full_' . date('Y-m-d_H-i-s') . '.log';
					$this->response->addheader('Content-Type: application/octet-stream');
					$this->response->addheader('Content-Disposition: attachment; filename="' . $download_name . '"');
					$this->response->setOutput(file_get_contents($log_filepath));
				}
			}
		} else {
			$this->session->data['error'] = $this->language->get('text_empty');
			$this->response->redirect($this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'], true));
			return;
		}
	}

	public function purge() {
		$this->load->language('tool/sql_profiler');

		if (!$this->user->hasPermission('modify', 'tool/sql_profiler') && !$this->user->hasPermission('modify', 'tool/log')) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->response->redirect($this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'], true));
			return;
		}

		$log_filepath = DIR_LOGS . 'db_profiler.log';
		$old_filepath = $log_filepath . '.old';
		$lock_filepath = $log_filepath . '.lock';

		$lock_handle = @fopen($lock_filepath, 'c');

		if ($lock_handle && flock($lock_handle, LOCK_EX)) {
			file_put_contents($log_filepath, '');

			if (file_exists($old_filepath)) {
				@unlink($old_filepath);
			}

			flock($lock_handle, LOCK_UN);
			fclose($lock_handle);

			$this->session->data['success'] = $this->language->get('text_success');
		}

		$this->response->redirect($this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'], true));
	}
}
