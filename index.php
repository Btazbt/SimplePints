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
	$RecipesPath = 22;
	// Row 22 is RecipesPath (recipes), a folder name inside usr/.
	$LinkColor = 23;
	// Row 23 is LinkColor, a CSS color for hyperlinks. Blank keeps current colors.


	//require_once __DIR__.'/includes/config.php';
	//require_once __DIR__.'/admin/includes/managers/tap_manager.php';
	
	//This can be used to choose between CSV or MYSQL DB
	$db = false;

	// Keep PHP warnings out of the HTML response. php-fpm still logs them.
	ini_set('display_errors', '0');
	ini_set('html_errors', '0');

	require_once __DIR__.'/sp_functions.php';
	
	// Setup array for all the beers that will be contained in the list
	$beers = array();
	
	// read in config file info into arrays
	$config = sp_read_config($usrPath.$configFile);
	if ($config === false) {
		sp_fail();
	}
	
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
	$beerRows = sp_read_csv_rows(sp_usr_file(isset($config[$beersFile]) ? $config[$beersFile] : ''));
	if ($beerRows === false) {
		sp_fail();
	}
	foreach ($beerRows as $data) {
			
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
				"recipeLink" => sp_col($data, 10),
				//"startAmount" => $data[8],
				//"amountPoured" => $data[9],
				//"remainAmount" => $data[10],
				//"srmRgb" => $data[11]
			);
			$beers[$beeritem['onTapNumber']] = $beeritem;	

	}

	$SRMlookup = array();
	if($config[$UseColorsXML]) {
		$SRMlookup = sp_load_srm_colors('colors.xml');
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
		<?php echo sp_link_color_style(isset($config[$LinkColor]) ? $config[$LinkColor] : ''); ?>
		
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
												$bugu = sp_bugu($beer['og'], $beer['ibu']);
												if ($bugu === null) {
													echo '—';
												} else {
													echo e($bugu);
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
									<?php
										$recipeHref = sp_recipe_href(
											isset($beer['recipeLink']) ? $beer['recipeLink'] : '',
											isset($config[$RecipesPath]) ? $config[$RecipesPath] : ''
										);
										if ($recipeHref !== '') {
											echo '<p class="recipe-link"><a href="' . e($recipeHref) . '" target="_blank" rel="noopener noreferrer">Recipe</a></p>';
										}
									?>
								</td>
							
								<?php if(($config[$ShowAbvCol]) && ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3><?php
											$kcal = sp_kcal($beer['og'], $beer['fg']);
											if ($kcal === null) {
												echo '—';
											} else {
												echo e(number_format($kcal)), " kCal";
											}
											?>
										</h3>
										<div class="abv-container">
											<?php
												// Simple ABV Formula
												// $abv = ($beer['og'] - $beer['fg']) * 131;
												// Complex ABV Formula
												$abv = sp_abv($beer['og'], $beer['fg'], true);
												if ($abv === null) {
													?><div class="abv-indicator"><div class="abv-full" style="height:0%"></div></div><?php
												} else {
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
												}
											?>
										</div>
										<h2><?php echo ($abv === null) ? '—' : e(number_format($abv, 1, '.', ',')."%"); ?> ABV</h2>
									</td>
								<?php } ?>
								
								<?php if(($config[$ShowAbvCol]) && ! ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3><?php
											$kcal = sp_kcal($beer['og'], $beer['fg']);
											if ($kcal === null) {
												echo '—';
											} else {
												echo e(number_format($kcal)), " kCal";
											}
											?>
										</h3>
										<div class="abv">
											<?php
												$abv = sp_abv($beer['og'], $beer['fg'], false);
											?>
										</div>
										<h2><?php echo ($abv === null) ? '—' : e(number_format($abv, 1, '.', ',')."%"); ?> ABV</h2>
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
