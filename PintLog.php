<?php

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
	$beersHistoryFile = 21;


	//require_once __DIR__.'/includes/config.php';
	//require_once __DIR__.'/admin/includes/managers/tap_manager.php';
	
	//This can be used to choose between CSV or MYSQL DB
	$db = false;  //not supported in Simple Pints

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
	$historyRows = sp_read_csv_rows(sp_usr_file(isset($config[$beersHistoryFile]) ? $config[$beersHistoryFile] : ''));
	if ($historyRows === false) {
		sp_fail();
	}
	$i = 0;
	foreach ($historyRows as $data) {
			$i++;
			$beeritem = array(
				"id" => sp_col($data, 0),
				"BatchNumber" => sp_col($data, 1),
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
			$beers[$i] = $beeritem;	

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
		<title>Simple Pints - Pint Log</title>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">

		<!-- Set location of Cascading Style Sheet -->
		<link rel="stylesheet" type="text/css" href="<?php echo $config[$sytleSheet] ?>">
		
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
					  <a href="<?php echo $config[$WebsiteUrl] ?>"><img src="<?php echo $usrPath . $config[$LogoUrl] . "?" . time(); ?>" height="200" alt=""></a>
					  <?php } else { ?>
                      <!-- http://bt.beerprojects.com/wordpress/ -->
					  <a href="<?php echo $config[$WebsiteUrl];?>"><img src="<?php echo $usrPath . $config[$LogoUrl] . "?" . time(); ?>" height="100" alt=""></a>
					  <?php } ?>
                </div>
				<div class="HeaderCenter">
					<h1 id="HeaderTitle">
						Pint Log
					</h1>
 					  <body>
    							<a href="index.php"><?php echo $config[$HeaderText]; ?>
					  </body>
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
								Batch<br>#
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
						$i=0;
						foreach($beers as $beer){
						//for($i = 1; $i <= $config[$NumberOfTaps]; $i++) {
					//	echo "Tap Count = ".$config[$NumberOfTaps]."      Curr# = ".$i."<br>";
						//if( isset($beers[$i]) ) {
						//	$beer = $beers[$i];
						$i++;
						if( isset($beer) and $i>1 ) {
							//echo $beer['id'];
					?>
							<tr class=" <?php if($i%2 > 0){ echo 'altrow'; }?>"
                            id="<?php echo $beer['id']; ?>">
								<?php if($config[$ShowTapNumCol]){ ?>
									<td class="tap-num">
										<span class="tapcircle"><?php echo $beer['BatchNumber']; ?></span>
                                        <?php if($config[$ShowBeerLabel]){ 
                                        	
											echo '<img src="';
											echo $usrPath.$beer['label']; 
											echo '" height="'.$config[$BeerLabelSize].'" alt="Beerl Label">';
											
										}?>
									</td>
								<?php } ?>
							
								<?php if($config[$ShowSrmCol]){ ?>
									<td class="srm">
										<h3><?php echo $beer['og']; ?> OG</h3>
										<h3><?php echo $beer['fg']; ?> FG</h3>
                                        <!--- <h3><?php echo $beer['srm']. " RGB:".sp_srm_color(isset($SRMlookup) ? $SRMlookup : array(), $beer['srm']); ?> FG</h3>  --->
										<div class="srm-container">
											<div class="srm-indicator" style="background-color: rgb(<?php 
											//echo $beer['srmRgb'] != "" ? $beer['srmRgb'] : "0,0,0" 
                                           if($config[$UseColorsXML]) { 
											  echo sp_srm_color(isset($SRMlookup) ? $SRMlookup : array(), $beer['srm']);
										   }
										   else { 
										   	echo srmToRGB($beer['srm']);
										   }
													?>)"></div>
											<div class="srm-stroke"></div> 
										</div>
										
										<h2><?php echo $beer['srm']; ?> SRM</h2>
									</td>
								<?php } ?>
							
								<?php if($config[$ShowIbuCol]){ ?>
									<td class="ibu">
										<h3>
											<?php 
												if( $beer['og'] > 1 ){
													echo number_format((($beer['ibu'])/(($beer['og']-1)*1000)), 2, '.', '');
												}else{
													echo '0.00';
												}
											?> 
											BU:GU
										</h3>
										
										<div class="ibu-container">
											<div class="ibu-indicator"><div class="ibu-full" style="height:<?php echo $beer['ibu'] > 100 ? 100 : $beer['ibu']; ?>%"></div></div>
												
											<?php 
												/*
												if( $remaining > 0 ){
													?><img class="ibu-max" src="img/ibu/offthechart.png" /><?php
												}
												*/
											?>
										</div>
										<h2><?php echo $beer['ibu']; ?> IBU</h2>
									</td>
								<?php } ?>
							
								<td class="name">
									<h1><?php echo $beer['beername']; ?></h1>
									<h2 class="subhead"><?php echo str_replace("_","",$beer['style']); ?></h2>
									<p><?php echo $beer['notes']; ?></p>
								</td>
							
								<?php if(($config[$ShowAbvCol]) && ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3><?php
											$calfromalc = (1881.22 * ($beer['fg'] * ($beer['og'] - $beer['fg'])))/(1.775 - $beer['og']);
											$calfromcarbs = 3550.0 * $beer['fg'] * ((0.1808 * $beer['og']) + (0.8192 * $beer['fg']) - 1.0004);
											if ( ($beer['og'] == 1) && ($beer['fg'] == 1 ) ) {
												$calfromalc = 0;
												$calfromcarbs = 0;
												}
											echo number_format($calfromalc + $calfromcarbs), " kCal";
											?>
										</h3>
										<div class="abv-container">
											<?php
												// Simple ABV Formula
												// $abv = ($beer['og'] - $beer['fg']) * 131;
												// Complex ABV Formula
												$abv = (76.08 * ($beer['og']-$beer['fg']) / (1.775-$beer['og'])) * ($beer['fg'] / 0.794);
												$numCups = 0;
												$remaining = $abv * 20;
												do{
														if( $remaining < 100 ){
																$level = $remaining;
														}else{
																$level = 100;
														}
														?><div class="abv-indicator"><div class="abv-full" style="height:<?php echo $level; ?>%"></div></div><?php
														
														$remaining = $remaining - $level;
														$numCups++;
												}while($remaining > 0 && $numCups < 2);
												
												if( $remaining > 0 ){
													?><div class="abv-offthechart"></div><?php
												}
											?>
										</div>
										<h2><?php echo number_format($abv, 1, '.', ',')."%"; ?> ABV</h2>
									</td>
								<?php } ?>
								
								<?php if(($config[$ShowAbvCol]) && ! ($config[$ShowAbvImg])){ ?>
									<td class="abv">
										<h3><?php
											$calfromalc = (1881.22 * ($beer['fg'] * ($beer['og'] - $beer['fg'])))/(1.775 - $beer['og']);
											$calfromcarbs = 3550.0 * $beer['fg'] * ((0.1808 * $beer['og']) + (0.8192 * $beer['fg']) - 1.0004);
											if ( ($beer['og'] == 1) && ($beer['fg'] == 1 ) ) {
												$calfromalc = 0;
												$calfromcarbs = 0;
												}
											echo number_format($calfromalc + $calfromcarbs), " kCal";
											?>
										</h3>
										<div class="abv">
											<?php
												$abv = ($beer['og'] - $beer['fg']) * 131;
											?>
										</div>
										<h2><?php echo number_format($abv, 1, '.', ',')."%"; ?> ABV</h2>
									</td>
								<?php } ?>
								
                                <!-- Functionality Removed  This should be false all the time  -->
								<?php if($config[$ShowKegCol]){ ?>
									<td class="keg">
										
										
										<h3><?php echo number_format((($beer['startAmount'] - $beer['remainAmount']) * 128)); ?> fl oz poured</h3>
										<?php 
											// Code for new kegs that are not full
                                                                                        $tid = $beer['id'];
                                                                                        $sql = "Select kegId from taps where id=".$tid." limit 1";
                                                                                        $kegID = mysql_query($sql);
                                                                                        $kegID = mysql_fetch_array($kegID);
                                                                                        //echo $kegID[0];
                                                                                        $sql = "SELECT `kegTypes`.`maxAmount` as kVolume FROM  `kegs`,`kegTypes` where  kegs.kegTypeId = kegTypes.id and kegs.id =".$kegID[0]."";
                                                                                        $kvol = mysql_query($sql);
                                                                                        $kvol = mysql_fetch_array($kvol);
                                                                                        $kvol = $kvol[0];
                                                                                        $kegImgClass = "";
                                                                                        if ($beer['startAmount']>=$kvol) {
                                                                                        $percentRemaining = $beer['remainAmount'] / $beer['startAmount'] * 100;
                                                                                        } else {
                                                                                        $percentRemaining =  $beer['remainAmount'] / $kvol * 100;
                                                                                        }
											if( $beer['remainAmount'] <= 0 ) {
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
											<div class="keg-indicator"><div class="keg-full <?php echo $kegImgClass ?>" style="height:<?php echo $percentRemaining; ?>%"></div></div>
										</div>
										<h2><?php echo number_format(($beer['remainAmount'] * 128)); ?> fl oz left</h2>
									</td>
								<?php } ?>
							</tr>
						<?php }else{ ?>
							
						<?php } ?>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</body>
</html>
