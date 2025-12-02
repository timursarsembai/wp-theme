<?php
// Подключение базовых возможностей темы

if (!function_exists('it_blog_theme_setup')) {
	function it_blog_theme_setup() {
		// Заголовок документа управляется WordPress
		add_theme_support('title-tag');
		// Миниатюры записей
		add_theme_support('post-thumbnails');
		// HTML5-разметка для форм и списков
		add_theme_support('html5', [
			'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'
		]);
		// Регистрация меню
		register_nav_menus([
			'primary' => __('Главное меню', 'it-blog-theme'),
		]);
	}
}
add_action('after_setup_theme', 'it_blog_theme_setup');

// Подключение стилей и скриптов темы
function it_blog_theme_assets() {
	$theme_version = wp_get_theme()->get('Version');
	wp_enqueue_style('it-blog-theme-style', get_stylesheet_uri(), [], $theme_version);
	wp_enqueue_style('it-blog-theme-main', get_template_directory_uri() . '/assets/css/main.css', ['it-blog-theme-style'], $theme_version);

	wp_enqueue_script('it-blog-theme-js', get_template_directory_uri() . '/assets/js/theme.js', [], $theme_version, true);
	wp_localize_script('it-blog-theme-js', 'IT_THEME', [
		'ajaxUrl' => admin_url('admin-ajax.php')
	]);
}
add_action('wp_enqueue_scripts', 'it_blog_theme_assets');

// Опционально: добавить класс к меню с подменю для стилизации
function it_blog_theme_menu_css_class($classes, $item, $args, $depth) {
	if (in_array('menu-item-has-children', $classes, true)) {
		$classes[] = 'has-children';
	}
	return $classes;
}
add_filter('nav_menu_css_class', 'it_blog_theme_menu_css_class', 10, 4);

// Виджет-зоны (сайдбар)
function it_blog_theme_widgets_init() {
	register_sidebar([
		'name'          => __('Сайдбар', 'it-blog-theme'),
		'id'            => 'sidebar-1',
		'description'   => __('Правая колонка для виджетов', 'it-blog-theme'),
		'before_widget' => '<section id="%1$s" class="widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h3 class="widget-title">',
		'after_title'   => '</h3>',
	]);
}
add_action('widgets_init', 'it_blog_theme_widgets_init');

// Полное отключение комментариев
// 1) Убираем поддержку комментариев у всех публичных типов записей
add_action('init', function () {
	foreach (get_post_types() as $post_type) {
		if (post_type_supports($post_type, 'comments')) {
			remove_post_type_support($post_type, 'comments');
		}
		if (post_type_supports($post_type, 'trackbacks')) {
			remove_post_type_support($post_type, 'trackbacks');
		}
	}
});

// 2) Закрываем комментарии и пинги на фронтенде
add_filter('comments_open', '__return_false', 20, 2);
add_filter('pings_open', '__return_false', 20, 2);

// 3) Прячем уже существующие комментарии
add_filter('comments_array', function ($comments) {
	return [];
}, 10, 2);

// 4) Удаляем пункт «Комментарии» из меню админки
add_action('admin_menu', function () {
	remove_menu_page('edit-comments.php');
});

// 5) Перенаправляем попытки зайти на страницу комментариев
add_action('admin_init', function () {
	global $pagenow;
	if ($pagenow === 'edit-comments.php') {
		wp_safe_redirect(admin_url());
		exit;
	}
});

// 6) Прячем иконку комментариев в админ-баре
add_action('init', function () {
	if (is_admin_bar_showing()) {
		remove_action('admin_bar_menu', 'wp_admin_bar_comments_menu', 60);
	}
});

// ===========================
// Сегментация контента по H2 + AJAX
// ===========================

// Вспомогательная: транслитерация заголовков в латиницу (ЧПУ)
function it_blog_slugify_heading($text) {
	$text = wp_strip_all_tags($text);
	$text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
	// Базовая транслитерация: заменить кириллицу на латиницу (упрощенно)
	$map = [
		'А'=>'A','Б'=>'B','В'=>'V','Г'=>'G','Д'=>'D','Е'=>'E','Ё'=>'E','Ж'=>'Zh','З'=>'Z','И'=>'I','Й'=>'Y','К'=>'K','Л'=>'L','М'=>'M','Н'=>'N','О'=>'O','П'=>'P','Р'=>'R','С'=>'S','Т'=>'T','У'=>'U','Ф'=>'F','Х'=>'Kh','Ц'=>'Ts','Ч'=>'Ch','Ш'=>'Sh','Щ'=>'Shch','Ы'=>'Y','Э'=>'E','Ю'=>'Yu','Я'=>'Ya',
		'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'kh','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'shch','ы'=>'y','э'=>'e','ю'=>'yu','я'=>'ya'
	];
	$text = strtr($text, $map);
	$text = strtolower($text);
	$text = preg_replace('~[^a-z0-9]+~', '-', $text);
	$text = trim($text, '-');
	if ($text === '') {
		$text = 'section';
	}
	return $text;
}

// Разбить HTML контент поста на секции по H2, вернуть массив: [ [slug, title, html], ... ]
function it_blog_split_content_by_h2($content) {
	$sections = [];
	if (stripos($content, '<h2') === false) {
		return $sections;
	}

	$dom = new DOMDocument();
	libxml_use_internal_errors(true);
	$dom->loadHTML('<?xml encoding="utf-8" ?>' . $content);
	libxml_clear_errors();

	$body = $dom->getElementsByTagName('body')->item(0);
	if (!$body) { return []; }

	// Проверим общее количество H2
	$xpath = new DOMXPath($dom);
	$h2s = $xpath->query('//h2');
	if (!$h2s || $h2s->length < 2) {
		return [];
	}

	$prefaceHtml = '';
	$started = false;
	$currentHtml = '';
	$currentTitle = '';
	$currentSlug = '';
	$usedSlugs = [];

	foreach ($body->childNodes as $node) {
		if ($node instanceof DOMElement && strtolower($node->tagName) === 'h2') {
			if ($started && $currentHtml !== '') {
				$sections[] = ['slug' => $currentSlug, 'title' => $currentTitle, 'html' => $currentHtml];
			}
			$currentTitle = trim($node->textContent);
			$slug = it_blog_slugify_heading($currentTitle);
			$baseSlug = $slug; $k = 2;
			while (in_array($slug, $usedSlugs, true)) { $slug = $baseSlug.'-'.$k; $k++; }
			$usedSlugs[] = $slug;
			$currentSlug = $slug;
			$currentHtml = '';
			if (!$started && $prefaceHtml !== '') { $currentHtml .= $prefaceHtml; }
			$currentHtml .= it_blog_domnode_html($node);
			$started = true;
		} else {
			if (!$started) {
				$prefaceHtml .= it_blog_domnode_html($node);
			} else {
				$currentHtml .= it_blog_domnode_html($node);
			}
		}
	}
	if ($started && $currentHtml !== '') {
		$sections[] = ['slug' => $currentSlug, 'title' => $currentTitle, 'html' => $currentHtml];
	}

	return $sections;
}

// Вспомогательная: вернуть HTML узла DOM (без doctype/body)
function it_blog_domnode_html($node) {
	$doc = new DOMDocument();
	$doc->appendChild($doc->importNode($node, true));
	return $doc->saveHTML();
}

// Построить оглавление (TOC) из секций: извлекаем H2-H6, создаём список с якорями
function it_blog_build_toc($sections) {
	if (empty($sections)) { return ''; }
	$toc_items = [];
	foreach ($sections as $sec) {
		$slug = $sec['slug'];
		$html = $sec['html'];
		// Парсим HTML секции для извлечения заголовков
		$dom = new DOMDocument();
		libxml_use_internal_errors(true);
		$dom->loadHTML('<?xml encoding="utf-8" ?>'. $html);
		libxml_clear_errors();
		$xpath = new DOMXPath($dom);
		$headings = $xpath->query('//h2 | //h3 | //h4 | //h5 | //h6');
		if (!$headings || $headings->length === 0) { continue; }
		foreach ($headings as $h) {
			$level = (int)substr($h->tagName, 1); // h2 -> 2
			$text = trim($h->textContent);
			$toc_items[] = ['level' => $level, 'text' => $text, 'slug' => $slug, 'tag' => strtolower($h->tagName)];
		}
	}
	if (empty($toc_items)) { return ''; }
	// Формируем вложенный список
	$html = '<nav class="entry-toc" aria-label="Оглавление"><h2 class="entry-toc__title">Оглавление</h2><ul class="entry-toc__list">';
	$prev_level = 2;
	foreach ($toc_items as $item) {
		$lvl = $item['level'];
		$indent = max(0, $lvl - 2); // H2=0, H3=1, H4=2...
		$class = 'entry-toc__item entry-toc__item--level-'.$lvl;
		// H2 — кликабельная ссылка на секцию, остальные — просто текст (не переключают пагинацию)
		if ($item['tag'] === 'h2') {
			$html .= '<li class="'.$class.'"><a href="#'.esc_attr($item['slug']).'" class="entry-toc__link" data-toc-slug="'.esc_attr($item['slug']).'">'.esc_html($item['text']).'</a></li>';
		} else {
			$html .= '<li class="'.$class.'"><span class="entry-toc__text">'.esc_html($item['text']).'</span></li>';
		}
	}
	$html .= '</ul></nav>';
	return $html;
}

// Фильтруем the_content: добавляем контейнер для пагинации и данных секций
add_filter('the_content', function($content) {
	if (!is_singular() || !in_the_loop() || !is_main_query()) {
		return $content;
	}
	$sections = it_blog_split_content_by_h2($content);
	if (count($sections) < 2) {
		return $content; // оставляем как есть
	}

	// Отдадим ВСЕ секции в HTML для SEO (боты видят весь контент)
	$post_id = get_the_ID();
	$slugs = wp_json_encode(array_map(function($s){ return $s['slug']; }, $sections));
	$titles = wp_json_encode(array_map(function($s){ return $s['title']; }, $sections));

	$pagination = '<div class="entry-pagination" role="navigation" aria-label="Разделы статьи"></div>';
	$container_open = '<div class="entry-content-paged" data-post-id="'.esc_attr($post_id).'" data-slugs="'.esc_attr($slugs).'" data-titles="'.esc_attr($titles).'">';
	
	// Построить оглавление (TOC) из заголовков всех секций
	$toc_html = it_blog_build_toc($sections);
	
	// Вывести ВСЕ секции в HTML (JS скроет лишние)
	$pages_wrapper = '<div class="entry-pages">';
	foreach ($sections as $sec) {
		$pages_wrapper .= '<div class="entry-page" data-slug="'.esc_attr($sec['slug']).'">'.$sec['html'].'</div>';
	}
	$pages_wrapper .= '</div>';
	$container_close = '</div>';

	// Возвращаем контейнер со ВСЕМИ секциями
	return $container_open . $toc_html . $pages_wrapper . $pagination . $container_close;
});

// AJAX больше не нужен — все секции уже в HTML для прогрессивного улучшения
