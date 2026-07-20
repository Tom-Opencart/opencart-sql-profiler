<?php
class ControllerToolSqlProfiler extends Controller {
	private $error = array();

	public function index() {
		$this->load->language('tool/sql_profiler');

		$this->document->setTitle($this->language->get('heading_title'));

		if (!$this->user->hasPermission('access', 'tool/sql_profiler') && !$this->user->hasPermission('access', 'tool/log')) {
			$this->session->data['error'] = $this->language->get('error_permission');
			$this->response->redirect($this->url->link('common/dashboard', 'user_token=' . $this->session->data['user_token'], true));
		}

		$sort_direction = isset($this->request->get['sort']) ? $this->request->get['sort'] : 'desc';
		$view_mode = isset($this->request->get['mode']) ? $this->request->get['mode'] : 'all';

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

		if (file_exists($log_filepath)) {
			$file_size = filesize($log_filepath);

			if ($file_size >= 5242880) { // 5MB Limit Warning
				$data['error_warning'] = sprintf($this->language->get('error_oversize'), basename($log_filepath), round($file_size / 1024 / 1024, 2) . ' МБ');
			}

			$log_raw = file_get_contents($log_filepath);

			if (!empty($log_raw)) {
				$report_sections = explode('==================================================', $log_raw);

				foreach ($report_sections as $section) {
					$section = trim($section);
					if (empty($section)) continue;

					preg_match('/Request URI:\s*(.*?)\n/i', $section, $uri_match);
					preg_match('/Page Generation:\s*~(.*?)\n/i', $section, $page_match);
					preg_match('/Database Time:\s*(.*?)\n/i', $section, $db_match);
					preg_match('/Total Queries:\s*(.*?)\n/i', $section, $count_match);

					$request_uri = isset($uri_match[1]) ? trim($uri_match[1]) : 'N/A';
					$page_time = isset($page_match[1]) ? trim($page_match[1]) : 'N/A';
					$db_time = isset($db_match[1]) ? trim($db_match[1]) : 'N/A';
					$total_queries = isset($count_match[1]) ? trim($count_match[1]) : '0';

					preg_match_all('/--- QUERY #\d+ ---\s*\nDuration:\s*([\d\.]+)\s*ms\s*\nCaller:\s*(.*?)\s*\nSQL:\s*(.*?)(?=\n--- QUERY|\n$)/su', $section, $query_matches, PREG_SET_ORDER);

					foreach ($query_matches as $q_match) {
						$duration_ms = (float)$q_match[1];
						$caller_location = trim($q_match[2]);
						$sql_statement = trim($q_match[3]);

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

						$profile_entries[] = array(
							'request_uri'     => $request_uri,
							'page_time'       => $page_time,
							'db_time'         => $db_time,
							'total_queries'   => $total_queries,
							'caller_location' => $caller_location,
							'duration'        => $duration_ms,
							'sql_statement'   => $sql_statement,
							'severity_class'  => $severity_class,
							'severity_title'  => $severity_title
						);
					}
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
		}

		$log_filepath = DIR_LOGS . 'db_profiler.log';
		$export_mode = isset($this->request->get['mode']) ? $this->request->get['mode'] : 'log';
		$filter_mode = isset($this->request->get['filter']) ? $this->request->get['filter'] : 'all';

		if (file_exists($log_filepath) && filesize($log_filepath) > 0) {
			if ($export_mode == 'ai') {
				// Генерация системного промпта для ИИ (Markdown)
				$raw_content = file_get_contents($log_filepath);
				$sections = explode('==================================================', $raw_content);

				$ai_prompt = "# 🤖 Запрос на анализ производительности SQL в OpenCart\n\n";
				$ai_prompt .= "Ты — эксперт по оптимизации баз данных MySQL и архитектуре OpenCart 3.x / ocStore.\n";
				$ai_prompt .= "Ниже предоставлен структурированный лог медленных SQL-запросов, зафиксированных профилировщиком OpenCart Database Query Profiler.\n\n";
				$ai_prompt .= "### 📋 Твоя задача:\n";
				$ai_prompt .= "1. Проанализируй каждый представленный медленный запрос.\n";
				$ai_prompt .= "2. Определи **причину задержки** (отсутствие индексов, тяжелые подзапросы, неэффективные JOIN, отсутствие LIMIT).\n";
				$ai_prompt .= "3. Напиши **готовое решение**:\n";
				$ai_prompt .= "   - Команду добавления индексов: `ALTER TABLE " . DB_PREFIX . "... ADD INDEX ...` (с учётом префикса `" . DB_PREFIX . "`).\n";
				$ai_prompt .= "   - Способы оптимизации метода модели OpenCart.\n";
				$ai_prompt .= "   - Рекомендации по кэшированию.\n\n";
				$ai_prompt .= "=====================================================\n";
				$ai_prompt .= "## 📊 Данные медленных запросов OpenCart (Режим: " . ($filter_mode == 'critical' ? 'Только критические >100мс' : 'Все запросы') . ")\n";
				$ai_prompt .= "Дата генерации: " . date('Y-m-d H:i:s') . "\n";
				$ai_prompt .= "=====================================================\n\n";

				$query_num = 1;
				foreach ($sections as $section) {
					$section = trim($section);
					if (empty($section)) continue;

					preg_match('/Request URI:\s*(.*?)\n/i', $section, $uri_match);
					preg_match('/Page Generation:\s*~(.*?)\n/i', $section, $page_match);
					preg_match('/Database Time:\s*(.*?)\n/i', $section, $db_match);
					preg_match('/Total Queries:\s*(.*?)\n/i', $section, $count_match);

					$request_uri = isset($uri_match[1]) ? trim($uri_match[1]) : 'N/A';
					$page_time = isset($page_match[1]) ? trim($page_match[1]) : 'N/A';
					$db_time = isset($db_match[1]) ? trim($db_match[1]) : 'N/A';
					$total_queries = isset($count_match[1]) ? trim($count_match[1]) : '0';

					preg_match_all('/--- QUERY #\d+ ---\s*\nDuration:\s*([\d\.]+)\s*ms\s*\nCaller:\s*(.*?)\s*\nSQL:\s*(.*?)(?=\n--- QUERY|\n$)/su', $section, $matches, PREG_SET_ORDER);

					foreach ($matches as $m) {
						$duration_ms = (float)$m[1];
						$caller = trim($m[2]);
						$sql_text = trim($m[3]);

						if ($filter_mode == 'critical' && $duration_ms < 100) {
							continue;
						}

						$ai_prompt .= "### 🔴 Запрос #{$query_num} [Длительность: {$duration_ms} мс]\n";
						$ai_prompt .= "- **Страница:** `{$request_uri}`\n";
						$ai_prompt .= "- **Источник в OpenCart:** `{$caller}`\n";
						$ai_prompt .= "- **Контекст страницы:** Время генерации ~{$page_time} | Время БД: {$db_time} | Запросов на странице: {$total_queries}\n\n";
						$ai_prompt .= "```sql\n{$sql_text}\n```\n\n";
						$ai_prompt .= "---\n\n";
						$query_num++;
					}
				}

				if ($query_num === 1) {
					$ai_prompt .= "Запросы для выбранного фильтра не обнаружены.\n";
				}

				$download_name = 'sql_profiler_ai_prompt_' . date('Y-m-d_H-i-s') . '.md';
				$this->response->addheader('Content-Type: text/markdown; charset=utf-8');
				$this->response->addheader('Content-Disposition: attachment; filename="' . $download_name . '"');
				$this->response->setOutput($ai_prompt);
			} else {
				// Режим скачивания лога по выбранному фильтру
				if ($filter_mode == 'critical') {
					$raw_content = file_get_contents($log_filepath);
					$sections = explode('==================================================', $raw_content);
					
					$export_buffer = "=====================================================\n";
					$export_buffer .= "  CRITICAL DATABASE QUERIES PROFILE (> 100 ms)\n";
					$export_buffer .= "  Generated: " . date('Y-m-d H:i:s') . "\n";
					$export_buffer .= "=====================================================\n\n";

					$found_count = 0;
					foreach ($sections as $section) {
						preg_match_all('/--- QUERY #\d+ ---\s*\nDuration:\s*([\d\.]+)\s*ms\s*\nCaller:\s*(.*?)\s*\nSQL:\s*(.*?)(?=\n--- QUERY|\n$)/su', $section, $matches, PREG_SET_ORDER);
						foreach ($matches as $m) {
							$ms = (float)$m[1];
							if ($ms >= 100) {
								$found_count++;
								$export_buffer .= "#{$found_count} [{$ms} ms] Caller: {$m[2]}\n";
								$export_buffer .= "SQL: " . trim($m[3]) . "\n\n";
							}
						}
					}

					if ($found_count === 0) {
						$export_buffer .= "No SQL statements exceeded the 100 ms threshold.\n";
					}

					$download_name = 'critical_sql_queries_' . date('Y-m-d_H-i-s') . '.log';
					$this->response->addheader('Content-Type: application/octet-stream');
					$this->response->addheader('Content-Disposition: attachment; filename="' . $download_name . '"');
					$this->response->setOutput($export_buffer);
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
		}
	}

	public function purge() {
		$this->load->language('tool/sql_profiler');

		if (!$this->user->hasPermission('modify', 'tool/sql_profiler') && !$this->user->hasPermission('modify', 'tool/log')) {
			$this->session->data['error'] = $this->language->get('error_permission');
		} else {
			$log_filepath = DIR_LOGS . 'db_profiler.log';

			if (file_exists($log_filepath)) {
				$fp = fopen($log_filepath, 'w+');
				if ($fp) {
					fclose($fp);
				}
				$this->session->data['success'] = $this->language->get('text_success');
			}
		}

		$this->response->redirect($this->url->link('tool/sql_profiler', 'user_token=' . $this->session->data['user_token'], true));
	}
}
