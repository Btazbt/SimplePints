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

	global $link;	
	//require_once __DIR__.'/includes/config_names.php';

	$usrPath = "usr/";
	$configFile= "configs.csv";
	// Column order of config file
	$ShowTapNumCol = 0;
	$ShowBeerLabel = 1;
	$ShowSrmCol = 2;
	$ShowIbuCol = 3;
	$ShowCalCol = 4;
	$ShowAbvCol = 5;
	$ShowAbvImg = 6;
	$ShowKegCol = 7;
	$UseHighResolution = 8;
	$LogoUrl = 9;
	$HeaderText = 10;
	$HeaderTextTruncLen = 11;
	$NumberOfTaps =12;
	$UseFlowMeter = 13;
	$UseColorsXML = 14;
	$HeaderBacklinkText = 15;
	$WebsiteUrl = 16;
	$beersFile= 17;
	$sytleSheet = 18;
	$BeerLabelSize = 19;
	$UseBeerHistory = 20;
	// Row 21 is beerhistoryFile (beer_history.csv), read by position.


	//require_once __DIR__.'/includes/config.php';
	//require_once __DIR__.'/admin/includes/managers/tap_manager.php';
	
	//This can be used to choose between CSV or MYSQL DB
	$db = false;

	// Keep PHP warnings out of the HTML response. php-fpm still logs them.
	ini_set('display_errors', '0');
	ini_set('html_errors', '0');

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

	// SRM above 40 is drawn as SRM 40. Values in $lookup were already validated as R,G,B.
	function sp_srm_color($lookup, $srm) {
		if (!is_array($lookup) || count($lookup) === 0) {
			return '';
		}
		$key = $srm;
		$capped = (is_numeric($srm) && (float)$srm > 40);
		if ($capped) {
			$key = '40';
		}
		if (isset($lookup[$key]) && is_string($lookup[$key]) && $lookup[$key] !== '') {
			return $lookup[$key];
		}
		if ($capped) {
			$closest = '';
			$closestDist = null;
			foreach ($lookup as $candidate => $rgb) {
				if (!is_numeric($candidate) || !is_string($rgb) || $rgb === '') {
					continue;
				}
				$dist = abs((float)$candidate - 40);
				if ($closestDist === null || $dist < $closestDist) {
					$closestDist = $dist;
					$closest = $rgb;
				}
			}
			return $closest;
		}
		return '';
	}

	function sp_label_height($config, $index) {
		$height = (isset($config[$index]) ? (int)$config[$index] : 0);
		if ($height <= 0) {
			return 200;
		}
		return $height;
	}
	
	// Setup array for all the beers that will be contained in the list
	$beers = array();
	
	// read in config file info into arrays
	$handle = sp_open_csv($usrPath.$configFile);
	if ($handle === false) {
		sp_fail();
	}
	$config = array();
	$configPos = 0;
	while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			$config[$configPos] = sp_col($data, 1);
			//echo "configPos: ".$configPos."     FileLabel: ".$data[0]."         File Value: ".$data[1]."         Config  Value: ".$config[$configPos]."<br>";
			//echo "Array Test, ShowKegCol pos= ".$ShowKegCol."       Value = ".$config[$ShowKegCol]."<br>";

			$configPos++;
		}
	fclose($handle);
	
	//echo "If test";
	//if($config[$ShowKegCol]){ 
	//		echo "ShowKegCol = True";
	//}
	//else {
	//	echo "ShowKegCol = False";
	//}

	// writes csv info into arrays		
   //$beersurl = "beers.csv";
	//$handle = fopen($beersurl, "r");		
	$handle = sp_open_csv(sp_usr_file(isset($config[$beersFile]) ? $config[$beersFile] : ''));
	if ($handle === false) {
		sp_fail();
	}
	while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			
			$beeritem = array(
				"id" => sp_col($data, 0),
				"onTapNumber" => sp_col($data, 1),
				"beername" => sp_col($data, 2),
				"style" => sp_col($data, 3),
				"notes" => sp_col($data, 4),
				"og" => sp_col($data, 5),
				"fg" => sp_col($data, 6),
				"srm" => sp_col($data, 7),
				"ibu" => sp_col($data, 8),
				"label" => sp_col($data, 9),
				//"startAmount" => $data[8],
				//"amountPoured" => $data[9],
				//"remainAmount" => $data[10],
				//"srmRgb" => $data[11]
			);
			$beers[$beeritem['onTapNumber']] = $beeritem;	

	}
	fclose($handle);


	if($config[$UseColorsXML]) {
		//Read Colors.xml
		$SRMlookup = array();
		// xml file path 
		$path = "colors.xml"; 
		if (is_file($path) && is_readable($path)) {
			// Read entire file into string 
			$xmlfile = file_get_contents($path); 
			if ($xmlfile !== false) {
				// LIBXML_NONET refuses external-entity network loads.
				libxml_use_internal_errors(true);
				// Convert xml string into an object 
				$new = simplexml_load_string($xmlfile, 'SimpleXMLElement', LIBXML_NONET); 
				libxml_clear_errors();
				if ($new !== false) {
					// Convert into json 
					$con = json_encode($new); 
					// Convert into associative array 
					$newArr  = json_decode($con, true); 
					//print_r($newArr); 
					// Array ( [COLOR] => Array ( [0] => Array ( [SRM] => 0.1 [RGB] => 248,248,230 ) [1] => Array ( [SRM] => 0.2 [RGB] => 248,248,220 ) [2] => Array ( [SRM] => 0.3 [RGB] => 247,247,199 ) [3] => Array ( [SRM] => 0.4 [RGB] => 244,249,185 ) [4] => Array ( [SRM] => 0.5 [RGB] => 247,249,180 ) [5] => Array ( [SRM] => 0.6 [RGB] => 248,249,178 ) [6] => Array ( [SRM] => 0.7 [RGB] => 244,246,169 ) [7] => Array ( [SRM] => 0.8 [RGB] => 245,247,166 ) 
					if (isset($newArr['COLOR']) && is_array($newArr['COLOR'])) {
						foreach ($newArr ['COLOR'] as $value){
						 //echo $value["SRM"];
						 if (isset($value["SRM"], $value["RGB"]) && is_string($value["RGB"]) && preg_match('/\A[0-9]{1,3},[0-9]{1,3},[0-9]{1,3}\z/', $value["RGB"])) {
						 	$SRMlookup[$value["SRM"]] = $value["RGB"] ;
						 }
						 //echo "SRM: ".$value["SRM"]."    RGB:  ".$SRMlookup[$value["SRM"]]." \n";
						 
						}
					}
					//print_r($SRMlookup);
				}
			}
		}
	}


	function srmToRGB($srm) {
		// Live exponential SRM fallback, used when UseColorsXML is off.
		if ($srm === null || $srm === '') {
			$srm = 0.0;
		} else {
			$srm = (float)$srm;
		}
		if ($srm == 0) {
			return '255,255,255';
		} else if ($srm <= 1) {
			return '248,238,230';
		} else if ($srm > 30) {
			return '16,11,10';
		}
		$r = (int)round(240 * exp(-0.055 * $srm) + 12);
		$g = (int)round(250 * exp(-0.075 * $srm) + 8);
		$b = (int)round(140 * exp(-0.12 * $srm) + 8);
		return $r.','.$g.','.$b;
	}
	
	
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN"
"http://www.w3.org/TR/html4/strict.dtd">

<html>
	<head>
		<title>Simple Pints</title>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">

		<!-- Set location of Cascading Style Sheet -->
		<link rel="stylesheet" type="text/css" href="<?php echo e($config[$sytleSheet]) ?>">
		
		<?php if($config[$UseHighResolution]) { ?>
			<link rel="stylesheet" type="text/css" href="high-res.css">
		<?php } ?>
		
		<link rel="shortcut icon" href="img/pint.ico">
	</head> 

	<body>
		<div class="bodywrapper">
			<!-- Header with Brewery Logo and Project Name -->
			<div class="header clearfix">
				<div class="HeaderLeft">
					<?php if($config[$UseHighResolution]) { ?>			
					  <a href="<?php echo e(sp_href($config[$WebsiteUrl])) ?>"><img src="<?php echo e(sp_usr_file($config[$LogoUrl]) . "?" . time()); ?>" height="200" alt=""></a>
					  <?php } else { ?>
                      <!-- http://bt.beerprojects.com/wordpress/ -->
					  <a href="<?php echo e(sp_href($config[$WebsiteUrl]));?>"><img src="<?php echo e(sp_usr_file($config[$LogoUrl]) . "?" . time()); ?>" height="100" alt=""></a>
					  <?php } ?>
                </div>
				<div class="HeaderCenter">
					<h1 id="HeaderTitle">
						<?php
							//if (mb_strlen($config[$HeaderText], 'UTF-8') > ($config[$HeaderTextTruncLen])) {
							//	$headerTextTrunced = substr($config[$HeaderText],0,$config[$HeaderTextTruncLen]) . "...";
							//	echo $headerTextTrunced ; }
							//else
								echo e($config[$HeaderText]);
						?>
					</h1>
					<?php if(!empty($config[$UseBeerHistory])) { ?>
					<a href="<?php echo e(sp_href($config[$WebsiteUrl].'simplepints/PintLog.php')); ?>">Pint Log</a>
					<?php } ?>
				</div>
				<div class="HeaderRight">
                 <table cellspacing="0">
					<tr>
					<?php if($config[$UseHighResolution]) { ?>			
						<a href="https://github.com/Btazbt/SimplePints"><img src="img/SimplePints-4k.png" height="200" alt=""></a>
					<?php } else { ?>
						<a href="https://github.com/Btazbt/SimplePints"><img src="img/SimplePints.png" height="100" alt=""></a>
					<?php } ?>
                 </tr>
                </table>   
				</div>
			</div>
            
			<!-- End Header Bar -->
			
			<table>
				<thead>
					<tr>
						<?php if($config[$ShowTapNumCol]){ ?>
							<th class="tap-num">
								TAP<br>#
							</th>
						<?php } ?>
						
						<?php if($config[$ShowSrmCol]){ ?>
							<th class="srm">
								GRAVITY<hr>COLOR
							</th>
						<?php } ?>
						
						<?php if($config[$ShowIbuCol]){ ?>
							<th class="ibu">
								BALANCE<hr>BITTERNESS
							</th>
						<?php } ?>
						
						<th class="name">
							BEER NAME &nbsp; & &nbsp; STYLE<hr>TASTING NOTES
						</th>
						
						<?php if($config[$ShowAbvCol]){ ?>
							<th class="abv">
								CALORIES<hr>ALCOHOL
							</th>
						<?php } ?>
						
						<?php if($config[$ShowKegCol]){ ?>
							<th class="keg">
								POURED<hr>REMAINING
							</th>
						<?php } ?>
					</tr>
				</thead>
				<tbody>
					<?php 
					//echo "Tap Count = ".$config[$NumberOfTaps]."<br>";
						for($i = 1; $i <= $config[$NumberOfTaps]; $i++) {
					//	echo "Tap Count = ".$config[$NumberOfTaps]."      Curr# = ".$i."<br>";
						if( isset($beers[$i]) ) {
							$beer = $beers[$i];
					?>
							<tr class="<?php if($i%2 > 0){ echo 'altrow'; }?>" id="<?php echo e($beer['id']); ?>">
								<?php if($config[$ShowTapNumCol]){ ?>
									<td class="tap-num">
										<span class="tapcircle"><?php echo $i; ?></span>
                                        <?php if($config[$ShowBeerLabel]){ 
                                        	echo '<img src="';
											echo e(sp_usr_file($beer['label'])); 
											echo '" height="' . sp_label_height($config, $BeerLabelSize) . '" alt="Beerl Label">';
										}?>
									</td>
								<?php } ?>
							
								<?php if($config[$ShowSrmCol]){ ?>
									<td class="srm">
										<h3><?php echo e($beer['og']); ?> OG</h3>
										<h3><?php echo e($beer['fg']); ?> FG</h3>
                                        <!--- <h3><?php echo e($beer['srm'] . " RGB:" . sp_srm_color(isset($SRMlookup) ? $SRMlookup : array(), $beer['srm'])); ?> FG</h3>  --->
										<div class="srm-container">
											<div class="srm-indicator" style="background-color: rgb(<?php 
											//echo $beer['srmRgb'] != "" ? $beer['srmRgb'] : "0,0,0" 
                                           if($config[$UseColorsXML]) { 
											  echo e(sp_srm_color(isset($SRMlookup) ? $SRMlookup : array(), $beer['srm']));
										   }
										   else { 
											  echo e(srmToRGB($beer['srm']));
										   }
													?>)"></div>
											<div class="srm-stroke"></div> 
										</div>
										
										<h2><?php echo e($beer['srm']); ?> SRM</h2>
									</td>
								<?php } ?>
							
								<?php if($config[$ShowIbuCol]){ ?>
									<td class="ibu">
										<h3>
											<?php 
												if( sp_num($beer['og']) > 1 ){
													echo e(number_format((sp_num($beer['ibu'])/((sp_num($beer['og'])-1)*1000)), 2, '.', ''));
												}else{
													echo '0.00';
												}
											?> 
											BU:GU
										</h3>
										
										<div class="ibu-container">
											<div class="ibu-indicator"><div class="ibu-full" style="height:<?php echo e(sp_css_percent($beer['ibu'], 100)); ?>%"></div></div>
												
											<?php 
												/*
												if( $remaining > 0 ){
													?><img class="ibu-max" src="img/ibu/offthechart.png" /><?php
												}
												*/
											?>
										</div>
										<h2><?php echo e($beer['ibu']); ?> IBU</h2>
									</td>
								<?php } ?>
							
								<td class="name">
									<h1><?php echo e($beer['beername']); ?></h1>
									<h2 class="subhead"><?php echo e(str_replace("_","",$beer['style'])); ?></h2>
									<p><?php echo e($beer['notes']); ?></p>
								</td>
							
								<?php if(($config[$ShowAbvCol]) && ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3><?php
											$calfromalc = (1881.22 * (sp_num($beer['fg']) * (sp_num($beer['og']) - sp_num($beer['fg']))))/(1.775 - sp_num($beer['og']));
											$calfromcarbs = 3550.0 * sp_num($beer['fg']) * ((0.1808 * sp_num($beer['og'])) + (0.8192 * sp_num($beer['fg'])) - 1.0004);
											if ( (sp_num($beer['og']) == 1) && (sp_num($beer['fg']) == 1 ) ) {
												$calfromalc = 0;
												$calfromcarbs = 0;
												}
											echo e(number_format($calfromalc + $calfromcarbs)), " kCal";
											?>
										</h3>
										<div class="abv-container">
											<?php
												// Simple ABV Formula
												// $abv = ($beer['og'] - $beer['fg']) * 131;
												// Complex ABV Formula
												$abv = (76.08 * (sp_num($beer['og'])-sp_num($beer['fg'])) / (1.775-sp_num($beer['og']))) * (sp_num($beer['fg']) / 0.794);
												$numCups = 0;
												$remaining = $abv * 20;
												do{
														if( $remaining < 100 ){
																$level = $remaining;
														}else{
																$level = 100;
														}
														?><div class="abv-indicator"><div class="abv-full" style="height:<?php echo e($level); ?>%"></div></div><?php
														
														$remaining = $remaining - $level;
														$numCups++;
												}while($remaining > 0 && $numCups < 2);
												
												if( $remaining > 0 ){
													?><div class="abv-offthechart"></div><?php
												}
											?>
										</div>
										<h2><?php echo e(number_format($abv, 1, '.', ',')."%"); ?> ABV</h2>
									</td>
								<?php } ?>
								
								<?php if(($config[$ShowAbvCol]) && ! ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3><?php
											$calfromalc = (1881.22 * (sp_num($beer['fg']) * (sp_num($beer['og']) - sp_num($beer['fg']))))/(1.775 - sp_num($beer['og']));
											$calfromcarbs = 3550.0 * sp_num($beer['fg']) * ((0.1808 * sp_num($beer['og'])) + (0.8192 * sp_num($beer['fg'])) - 1.0004);
											if ( (sp_num($beer['og']) == 1) && (sp_num($beer['fg']) == 1 ) ) {
												$calfromalc = 0;
												$calfromcarbs = 0;
												}
											echo e(number_format($calfromalc + $calfromcarbs)), " kCal";
											?>
										</h3>
										<div class="abv">
											<?php
												$abv = (sp_num($beer['og']) - sp_num($beer['fg'])) * 131;
											?>
										</div>
										<h2><?php echo e(number_format($abv, 1, '.', ',')."%"); ?> ABV</h2>
									</td>
								<?php } ?>
								
                                <!-- Functionality Removed  This should be false all the time  -->
								<?php if($config[$ShowKegCol]){ ?>
									<td class="keg">
										
										
										<h3><?php
											$startAmount = (isset($beer['startAmount']) && is_numeric($beer['startAmount'])) ? (float)$beer['startAmount'] : 0;
											$remainAmount = (isset($beer['remainAmount']) && is_numeric($beer['remainAmount'])) ? (float)$beer['remainAmount'] : 0;
											echo e(number_format(($startAmount - $remainAmount) * 128));
										?> fl oz poured</h3>
										<?php 
											// Keg volume used to come from a MySQL query built with the beer id.
											// That query is removed: it was SQL injection, and mysql_* is gone on current PHP.
											$kegImgClass = "";
											$percentRemaining = ($startAmount > 0) ? ($remainAmount / $startAmount * 100) : 0;
											if( $remainAmount <= 0 ) {
												$kegImgClass = "keg-empty";
												$percentRemaining = 100; }
											else if( $percentRemaining < 15 )
												$kegImgClass = "keg-red";
											else if( $percentRemaining < 25 )
												$kegImgClass = "keg-orange";
											else if( $percentRemaining < 45 )
												$kegImgClass = "keg-yellow";
											else if ( $percentRemaining < 100 )
												$kegImgClass = "keg-green";
											else if( $percentRemaining >= 100 )
												$kegImgClass = "keg-full";
										?>
										<div class="keg-container">
											<div class="keg-indicator"><div class="keg-full <?php echo e($kegImgClass) ?>" style="height:<?php echo e($percentRemaining); ?>%"></div></div>
										</div>
										<h2><?php echo e(number_format($remainAmount * 128)); ?> fl oz left</h2>
									</td>
								<?php } ?>
							</tr>
						<?php }else{ ?>
							<tr class="<?php if($i%2 > 0){ echo 'altrow'; }?>">
								<?php if($config[$ShowTapNumCol]){ ?>
									<td class="tap-num">
										<span class="tapcircle"><?php echo $i; ?></span>
									</td>
								<?php } ?>
							
								<?php if($config[$ShowSrmCol]){ ?>
									<td class="srm">
										<h3></h3>										
										<div class="srm-container">
											<div class="srm-indicator"></div>
											<div class="srm-stroke"></div> 
										</div>
										
										<h2></h2>
									</td>
								<?php } ?>
							
								<?php if($config[$ShowIbuCol]){ ?>
									<td class="ibu">
										<h3></h3>										
										<div class="ibu-container">
											<div class="ibu-indicator"><div class="ibu-full" style="height:0%"></div></div>
										</div>								
										<h2></h2>
									</td>
								<?php } ?>
							
								<td class="name">
									<h1>Nothing on tap</h1>
									<h2 class="subhead"></h2>
									<p></p>
								</td>
								
								<?php if(($config[$ShowAbvCol]) && ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3></h3>
										<div class="abv-container">
											<div class="abv-indicator"><div class="abv-full" style="height:0%"></div></div>
										</div>
										<h2></h2>
									</td>
								<?php } ?>

								<?php if(($config[$ShowAbvCol]) && ! ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3></h3>

										<h2></h2>
									</td>
								<?php } ?>								
								
								<?php if($config[$ShowKegCol]){ ?>
									<td class="keg">
										<h3></h3>
										<div class="keg-container">
											<div class="keg-indicator"><div class="keg-full keg-empty" style="height:0%"></div></div>
										</div>
										<h2>0 fl oz left</h2>
									</td>
								<?php } ?>
							</tr>
						<?php } ?>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</body>
</html>
