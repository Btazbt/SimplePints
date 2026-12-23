SimplePints is a digital taplist, created just for the home brewer. Display your current beers on tap with a sleek, digital presentation. No hard setup and easy to update. Requires PHP.


__Licensing:__

	Copyright (C) 2020-2026 Brian C Thompson

	GNU GENERAL PUBLIC LICENSE
	Version 3, 29 June 2007
	
	This program is free software: you can redistribute it and/or modify
	it under the terms of the GNU General Public License as published by
	the Free Software Foundation, either version 3 of the License, or
	(at your option) any later version.
	
	This program is distributed in the hope that it will be useful,
	but WITHOUT ANY WARRANTY; without even the implied warranty of
	MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
	GNU General Public License for more details.
	
	You should have received a copy of the GNU General Public License
	along with this program.  If not, see <http://www.gnu.org/licenses/>.

Full license text available in 'LICENSE.md'.


Questions? Comments? Want to Contribute?
https://github.com/Btazbt/SimplePints
also discussed at https://www.homebrewtalk.com/threads/simple-pints-a-digital-taplist.673101/

Majority of code pulled from RaspberryPints and adopted to remove MySQL usage.

Adapted from by RaspberryPints:
https://github.com/RaspberryPints

Inspired by the simplisity of Kegerface:
http://github.com/kegerface/kegerface

__Requires__:

- PHP
-- php7.3-xml
- webserver (i.e. apache)


__Setup__:

Copy the all the files into your webserver directroy (i.e. htdocs).  Then copy the files in the 'example' folder to the 'usr' folder.  This will product a working Simply Pints System.  Modify the config.csv,  beers.csv, and beer_history.csv as desired.

Recipe files live in `usr/recipes/` by default. Put recipe files in that folder, then set the `RecipeLink` column in `beers.csv` or `beer_history.csv` to the filename (for example `good-beer.html`). A full `http://` or `https://` URL is also accepted. Leave `RecipeLink` blank when a beer has no recipe. Older CSV files without the `RecipeLink` column still load.

`RecipesPath` in `configs.csv` is the folder name inside `usr/` (default `recipes`). If that row is missing, SimplePints uses `recipes`. 

`LinkColor` in `configs.csv` is a CSS color for hyperlinks, including recipe links (for example `yellow` or `#ffff00`). Leave it blank to keep the current link colors. If that row is missing, SimplePints keeps the current link colors. Quote values that contain commas, such as `"rgb(255, 255, 0)"`.

Click a beer label image on the tap list or Pint Log to open the full-size image in a new tab.

__Known Bugs:__

	All versions:
	- None


__Version History:__

	version 03.3
		- Beer label images open the full-size image in a new tab
	version 03.2
		- Added LinkColor config for hyperlink colors
	version 03.1
		- Added RecipeLink column and RecipesPath config
		- Recipe files live in usr/recipes/
	version 03.0
		- Added Pint Log.  A second webpage to show past beers
		- Fixed SRM > 40 color image
	version 02.0
		- Added logos
		- added examples folder and setup instructions in readme
		- added better beer color function (lookup vs algorithm)
		
	version 01.0 (beta release):
		- Initial working version
