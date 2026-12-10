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

	// Single filename inside usr/. Rejects directory traversal.
	function sp_usr_file($name) {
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
		return 'usr/' . $name;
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

	function sp_col($data, $index) {
		return (isset($data[$index]) ? $data[$index] : '');
	}

	function sp_num($value) {
		return (is_numeric($value) ? (float)$value : 0.0);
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
