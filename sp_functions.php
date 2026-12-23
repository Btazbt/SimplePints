<?php
/*
 * Copyright (C) 2020-2026 Brian C Thompson
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */

	function e($value) {
		return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
	}

	function sp_fail() {
		if (!headers_sent()) {
			http_response_code(500);
			header('Content-Type: text/plain; charset=UTF-8');
		}
		echo 'The tap list is unavailable.';
		exit;
	}

	// http(s) and same-site relative links only. Rejects javascript: and other schemes.
	function sp_href($url) {
		$url = trim((string)$url);
		if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url)) {
			return '';
		}
		if (preg_match('/\A[a-z][a-z0-9+.-]*:/i', $url)) {
			if (!preg_match('/\Ahttps?:\/\//i', $url)) {
				return '';
			}
		}
		if (strncmp($url, '//', 2) === 0 || strpos($url, '\\') !== false) {
			return '';
		}
		return $url;
	}

	// Single path segment inside usr/. Rejects directory traversal.
	function sp_usr_name($name) {
		$name = (string)$name;
		if ($name === '' || $name === '.' || $name === '..') {
			return '';
		}
		if (strpbrk($name, "/\\\0\"'<>?#") !== false || strpos($name, '..') !== false) {
			return '';
		}
		if (preg_match('/[\x00-\x1F\x7F]/', $name)) {
			return '';
		}
		return $name;
	}

	// Single filename inside usr/. Rejects directory traversal.
	function sp_usr_file($name) {
		$name = sp_usr_name($name);
		if ($name === '') {
			return '';
		}
		return 'usr/' . $name;
	}

	// Beer label href under usr/. Encodes spaces and special characters.
	// Empty when the filename is missing or unsafe.
	function sp_label_href($name) {
		$file = sp_usr_name(trim((string)$name));
		if ($file === '') {
			return '';
		}
		return 'usr/' . rawurlencode($file);
	}

	// Beer label image. When the filename is a safe usr/ file, wrap it in a
	// new-tab link to the full-size image. Empty or unsafe names stay unlinked.
	function sp_beer_label_html($label, $height) {
		$height = (int)$height;
		if ($height <= 0) {
			$height = 200;
		}
		$href = sp_label_href($label);
		$img = '<img src="' . e($href !== '' ? $href : sp_usr_file($label)) . '" height="' . e($height) . '" alt="Beerl Label">';
		if ($href === '') {
			return $img;
		}
		return '<a class="beer-label" href="' . e($href) . '" target="_blank" rel="noopener noreferrer" title="View larger beer label">'
			. $img
			. '</a>';
	}

	// Recipes folder name inside usr/. Missing or unsafe values use recipes.
	function sp_recipes_dir($configured) {
		$name = sp_usr_name(trim((string)$configured));
		if ($name === '') {
			return 'recipes';
		}
		return $name;
	}

	// Recipe href: http(s) URL, or a filename resolved under usr/<recipes dir>/.
	// javascript:, other schemes, and path traversal become an empty string.
	function sp_recipe_href($link, $recipesDir) {
		$link = trim((string)$link);
		if ($link === '' || preg_match('/[\x00-\x1F\x7F]/', $link)) {
			return '';
		}
		if (preg_match('/\A[a-z][a-z0-9+.-]*:/i', $link) || strncmp($link, '//', 2) === 0) {
			return sp_href($link);
		}
		$dir = sp_recipes_dir($recipesDir);
		$file = sp_usr_name($link);
		if ($file === '') {
			return '';
		}
		return 'usr/' . rawurlencode($dir) . '/' . rawurlencode($file);
	}

	function sp_open_csv($path) {
		if ($path === '' || !is_file($path) || !is_readable($path)) {
			return false;
		}
		$root = realpath('usr');
		$real = realpath($path);
		if ($root === false || $real === false) {
			return false;
		}
		$prefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
		if (strncmp($real, $prefix, strlen($prefix)) !== 0) {
			return false;
		}
		return fopen($real, 'r');
	}

	function sp_read_config($path) {
		$handle = sp_open_csv($path);
		if ($handle === false) {
			return false;
		}
		$config = array();
		$configPos = 0;
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			$config[$configPos] = sp_col($data, 1);
			$configPos++;
		}
		fclose($handle);
		return $config;
	}

	function sp_read_csv_rows($path) {
		$handle = sp_open_csv($path);
		if ($handle === false) {
			return false;
		}
		$rows = array();
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			$rows[] = $data;
		}
		fclose($handle);
		return $rows;
	}

	function sp_css_percent($value, $max) {
		$raw = (string)$value;
		if (preg_match('/\A[0-9]+(?:\.[0-9]+)?\z/', $raw)) {
			$n = (float)$raw;
			if ($n >= 0 && $n <= $max) {
				return $raw;
			}
			if ($n > $max) {
				return (string)(int)$max;
			}
		}
		return '0';
	}

	// CSS named colors plus transparent. Used only as a whitelist for LinkColor.
	function sp_css_named_color($name) {
		static $named = null;
		if ($named === null) {
			$named = array_fill_keys(array(
				'aliceblue', 'antiquewhite', 'aqua', 'aquamarine', 'azure', 'beige', 'bisque',
				'black', 'blanchedalmond', 'blue', 'blueviolet', 'brown', 'burlywood',
				'cadetblue', 'chartreuse', 'chocolate', 'coral', 'cornflowerblue', 'cornsilk',
				'crimson', 'cyan', 'darkblue', 'darkcyan', 'darkgoldenrod', 'darkgray',
				'darkgreen', 'darkgrey', 'darkkhaki', 'darkmagenta', 'darkolivegreen',
				'darkorange', 'darkorchid', 'darkred', 'darksalmon', 'darkseagreen',
				'darkslateblue', 'darkslategray', 'darkslategrey', 'darkturquoise',
				'darkviolet', 'deeppink', 'deepskyblue', 'dimgray', 'dimgrey', 'dodgerblue',
				'firebrick', 'floralwhite', 'forestgreen', 'fuchsia', 'gainsboro',
				'ghostwhite', 'gold', 'goldenrod', 'gray', 'green', 'greenyellow', 'grey',
				'honeydew', 'hotpink', 'indianred', 'indigo', 'ivory', 'khaki', 'lavender',
				'lavenderblush', 'lawngreen', 'lemonchiffon', 'lightblue', 'lightcoral',
				'lightcyan', 'lightgoldenrodyellow', 'lightgray', 'lightgreen', 'lightgrey',
				'lightpink', 'lightsalmon', 'lightseagreen', 'lightskyblue', 'lightslategray',
				'lightslategrey', 'lightsteelblue', 'lightyellow', 'lime', 'limegreen',
				'linen', 'magenta', 'maroon', 'mediumaquamarine', 'mediumblue',
				'mediumorchid', 'mediumpurple', 'mediumseagreen', 'mediumslateblue',
				'mediumspringgreen', 'mediumturquoise', 'mediumvioletred', 'midnightblue',
				'mintcream', 'mistyrose', 'moccasin', 'navajowhite', 'navy', 'oldlace',
				'olive', 'olivedrab', 'orange', 'orangered', 'orchid', 'palegoldenrod',
				'palegreen', 'paleturquoise', 'palevioletred', 'papayawhip', 'peachpuff',
				'peru', 'pink', 'plum', 'powderblue', 'purple', 'rebeccapurple', 'red',
				'rosybrown', 'royalblue', 'saddlebrown', 'salmon', 'sandybrown', 'seagreen',
				'seashell', 'sienna', 'silver', 'skyblue', 'slateblue', 'slategray',
				'slategrey', 'snow', 'springgreen', 'steelblue', 'tan', 'teal', 'thistle',
				'tomato', 'transparent', 'turquoise', 'violet', 'wheat', 'white',
				'whitesmoke', 'yellow', 'yellowgreen'
			), true);
		}
		$name = strtolower((string)$name);
		return isset($named[$name]) ? $name : '';
	}

	function sp_css_channel_ok($token, $allowPercent) {
		$token = (string)$token;
		if (preg_match('/\A[0-9]{1,3}(?:\.[0-9]+)?\z/', $token)) {
			$n = (float)$token;
			return is_finite($n) && $n >= 0 && $n <= 255;
		}
		if ($allowPercent && preg_match('/\A[0-9]{1,3}(?:\.[0-9]+)?%\z/', $token)) {
			$n = (float)$token;
			return is_finite($n) && $n >= 0 && $n <= 100;
		}
		return false;
	}

	function sp_css_alpha_ok($token) {
		$token = (string)$token;
		if (preg_match('/\A(?:0|1|0?\.[0-9]+|1\.0+)\z/', $token)) {
			$n = (float)$token;
			return is_finite($n) && $n >= 0 && $n <= 1;
		}
		if (preg_match('/\A[0-9]{1,3}(?:\.[0-9]+)?%\z/', $token)) {
			$n = (float)$token;
			return is_finite($n) && $n >= 0 && $n <= 100;
		}
		return false;
	}

	function sp_css_hue_ok($token) {
		return (bool)preg_match('/\A-?[0-9]+(?:\.[0-9]+)?(?:deg|rad|grad|turn)?\z/i', (string)$token);
	}

	function sp_css_percent_ok($token) {
		$token = (string)$token;
		if (!preg_match('/\A[0-9]{1,3}(?:\.[0-9]+)?%\z/', $token)) {
			return false;
		}
		$n = (float)$token;
		return is_finite($n) && $n >= 0 && $n <= 100;
	}

	// rgb()/rgba()/hsl()/hsla() with 3 or 4 numeric components. Rejects leftover punctuation.
	function sp_css_func_color($value) {
		if (!preg_match('/\A(rgba?|hsla?)\((.*)\)\z/i', $value, $m)) {
			return '';
		}
		$fn = strtolower($m[1]);
		$inner = trim($m[2]);
		if ($inner === '' || strpbrk($inner, '(){};:<>@\\\'"`') !== false) {
			return '';
		}
		if (preg_match('/[\x00-\x1F\x7F]/', $inner)) {
			return '';
		}
		$inner = str_replace(',', ' ', $inner);
		$inner = str_replace('/', ' ', $inner);
		$parts = preg_split('/\s+/', trim($inner));
		if (!is_array($parts) || (count($parts) !== 3 && count($parts) !== 4)) {
			return '';
		}
		$isRgb = ($fn === 'rgb' || $fn === 'rgba');
		if ($isRgb) {
			if (!sp_css_channel_ok($parts[0], true) || !sp_css_channel_ok($parts[1], true) || !sp_css_channel_ok($parts[2], true)) {
				return '';
			}
		} else {
			if (!sp_css_hue_ok($parts[0]) || !sp_css_percent_ok($parts[1]) || !sp_css_percent_ok($parts[2])) {
				return '';
			}
		}
		if (count($parts) === 4 && !sp_css_alpha_ok($parts[3])) {
			return '';
		}
		return strtolower($fn) . '(' . implode(', ', $parts) . ')';
	}

	// Safe CSS color for LinkColor. Empty string means keep the current link styling.
	function sp_css_color($value) {
		$value = trim((string)$value);
		if ($value === '' || strlen($value) > 64) {
			return '';
		}
		if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
			return '';
		}
		if (preg_match('/\A[A-Za-z]+\z/', $value)) {
			return sp_css_named_color($value);
		}
		if (preg_match('/\A#(?:[0-9A-Fa-f]{3}|[0-9A-Fa-f]{4}|[0-9A-Fa-f]{6}|[0-9A-Fa-f]{8})\z/', $value)) {
			return $value;
		}
		return sp_css_func_color($value);
	}

	// Style tag that recolors every hyperlink. Empty when the color is missing or invalid.
	function sp_link_color_style($configured) {
		$color = sp_css_color($configured);
		if ($color === '') {
			return '';
		}
		$safe = e($color);
		return '<style type="text/css">'
			. 'a,a:link,a:visited,a:hover,a:active,'
			. 'table p.recipe-link a,table p.recipe-link a:link,table p.recipe-link a:visited,'
			. 'table p.recipe-link a:hover,table p.recipe-link a:active{color:' . $safe . ';}'
			. '</style>';
	}

	function sp_col($data, $index) {
		return (isset($data[$index]) ? $data[$index] : '');
	}

	function sp_num($value) {
		return (is_numeric($value) ? (float)$value : 0.0);
	}

	function sp_is_num($value) {
		return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
	}

	// BU:GU needs a numeric IBU and an OG above 1. Otherwise there is nothing to divide.
	function sp_bugu($og, $ibu) {
		if (!sp_is_num($og) || !sp_is_num($ibu)) {
			return null;
		}
		$og = (float)$og;
		$ibu = (float)$ibu;
		$den = ($og - 1) * 1000;
		if ($og <= 1 || $den == 0.0) {
			return null;
		}
		return number_format($ibu / $den, 2, '.', '');
	}

	// Calories from OG and FG. Null when either value is not numeric or the denominator is zero.
	function sp_kcal($og, $fg) {
		if (!sp_is_num($og) || !sp_is_num($fg)) {
			return null;
		}
		$og = (float)$og;
		$fg = (float)$fg;
		$den = 1.775 - $og;
		if ($den == 0.0) {
			return null;
		}
		$calfromalc = (1881.22 * ($fg * ($og - $fg))) / $den;
		$calfromcarbs = 3550.0 * $fg * ((0.1808 * $og) + (0.8192 * $fg) - 1.0004);
		if ($og == 1 && $fg == 1) {
			$calfromalc = 0;
			$calfromcarbs = 0;
		}
		return $calfromalc + $calfromcarbs;
	}

	// ABV from OG and FG. The complex form is the one used with the ABV graphic.
	function sp_abv($og, $fg, $complex) {
		if (!sp_is_num($og) || !sp_is_num($fg)) {
			return null;
		}
		$og = (float)$og;
		$fg = (float)$fg;
		if ($complex) {
			$den = 1.775 - $og;
			if ($den == 0.0) {
				return null;
			}
			return (76.08 * ($og - $fg) / $den) * ($fg / 0.794);
		}
		return ($og - $fg) * 131;
	}

	function sp_label_height($config, $index) {
		$height = (isset($config[$index]) ? (int)$config[$index] : 0);
		if ($height <= 0) {
			return 200;
		}
		return $height;
	}

	// colors.xml keys are "0.1".."40": whole numbers have no decimal ("1", "10", "40").
	function sp_srm_table_key($srm) {
		$tenths = (int)round(((float)$srm) * 10);
		if ($tenths % 10 === 0) {
			return (string)(int)($tenths / 10);
		}
		return number_format($tenths / 10, 1, '.', '');
	}

	// Load colors.xml. RGB values are kept only when they are R,G,B integers.
	// LIBXML_NONET refuses external-entity network loads.
	function sp_load_srm_colors($path) {
		$lookup = array();
		if (!is_file($path) || !is_readable($path)) {
			return $lookup;
		}
		$xmlfile = file_get_contents($path);
		if ($xmlfile === false) {
			return $lookup;
		}
		libxml_use_internal_errors(true);
		$new = simplexml_load_string($xmlfile, 'SimpleXMLElement', LIBXML_NONET);
		libxml_clear_errors();
		if ($new === false) {
			return $lookup;
		}
		$newArr = json_decode(json_encode($new), true);
		if (!isset($newArr['COLOR']) || !is_array($newArr['COLOR'])) {
			return $lookup;
		}
		foreach ($newArr['COLOR'] as $value) {
			if (isset($value['SRM'], $value['RGB']) && is_string($value['RGB']) && preg_match('/\A[0-9]{1,3},[0-9]{1,3},[0-9]{1,3}\z/', $value['RGB'])) {
				$lookup[$value['SRM']] = $value['RGB'];
			}
		}
		return $lookup;
	}

	/*
	 * Table lookup for colors.xml.
	 * The table runs from 0.1 to 40.0 in 0.1 steps. The input is rounded to
	 * that 1 decimal place and formatted like the keys ("10", "4.6", "0.1").
	 * Inputs below 0.1, including 0 and negatives, are white: the table has
	 * no 0.0 row, and SRM 0 is white. Inputs above 40 use the 40 entry.
	 * A miss falls back to srmToRGB() instead of an empty color.
	 */
	function sp_srm_color($lookup, $srm) {
		if ($srm === null || $srm === '' || !is_numeric($srm)) {
			return srmToRGB($srm);
		}
		$n = (float)$srm;
		if (!is_finite($n)) {
			return srmToRGB($srm);
		}
		if ($n < 0.1) {
			return '255,255,255';
		}
		if ($n > 40) {
			$n = 40.0;
		}
		$key = sp_srm_table_key($n);
		if (is_array($lookup) && isset($lookup[$key]) && is_string($lookup[$key]) && $lookup[$key] !== '') {
			return $lookup[$key];
		}
		return srmToRGB($srm);
	}

	// Closed-form fit to the deLange 2008 average-beer spectral model
	// (5 cm path, D65, CIE 1931 2 degree observer, sRGB):
	//   channel = clamp(255 - a * (1 - exp(-k * SRM)), 0, 255)
	//   R a=287 k=0.0297, G a=275 k=0.0911, B a=263 k=0.331
	// SRM is clamped to 0..40. SRM 0 is white. Returns 'r,g,b' integers.
	function srmToRGB($srm) {
		if ($srm === null || $srm === '') {
			$srm = 0.0;
		} else {
			$srm = (float)$srm;
		}
		if (!is_finite($srm) || $srm < 0) {
			$srm = 0.0;
		} else if ($srm > 40) {
			$srm = 40.0;
		}
		$r = (int)round(255 - 287 * (1 - exp(-0.0297 * $srm)));
		$g = (int)round(255 - 275 * (1 - exp(-0.0911 * $srm)));
		$b = (int)round(255 - 263 * (1 - exp(-0.331 * $srm)));
		$r = max(0, min(255, $r));
		$g = max(0, min(255, $g));
		$b = max(0, min(255, $b));
		return $r.','.$g.','.$b;
	}
