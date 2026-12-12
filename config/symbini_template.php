<?php
$DEFAULT_LANG = 'en';			//Default language
$DEFAULT_PROJ_ID = 0;

// Collection search configuration
// The below will configure default category behavior in collection searches in collections/search/index.php, collections/index.php, and collections/editor/batchDuplicateGeorefCopy.php. Defaults will, in some of these pages, be overridden by session storage of the most recent query.
// The below can also be overriden by supplying catOrd, catExpnd, and/or catChk parameters in the URL, e.g., ...catOrd=1,3,4,5&catExpnd=Specimens_4&catChk=Specimens_1,Specimens_4
$CATORD = []; // a list of category ids (e.g. [1,2,3]) in the order in which you want them to appear in collection searches. All other categories will appear in their default order after those listed. Current assumption is that the same order will be desired for both specimen and observation categories
$CATEXPND = []; // a list of category ids (e.g. ["Specimens_1","Observations_2"]) that should be expanded by default in collection searches. All others will be collapsed by default.
$CATCHK = []; // a list of category ids (e.g. ["Specimens_1","Observations_3"]) that will be checked by default in collection searches. All others will be unchecked by default.

$DEFAULT_TITLE = '';
$EXTENDED_LANG = 'en';		//Add all languages you want to support separated by commas (e.g. en,es); currently supported languages: en,es
$TID_FOCUS = '';
$ADMIN_EMAIL = '';			//This is the email address used to contact the primary on this portal
$SYSTEM_EMAIL = ''; 	//This email address is used for system notifications (password reset requests, etc...) ex: noreply@yourdomain.edu
$CHARSET = 'UTF-8';					//ISO-8859-1 or UTF-8
$PORTAL_GUID = '';				//Typically a UUID
$SECURITY_KEY = '';				//Typically a UUID used to verify access to certain web service

$SERVER_HOST = 'localhost:80';				//fully qualified domain name or IP address of the server. e.g. 'symbiota.org' or 'localhost'
$CLIENT_ROOT = '';				//URL path to project root folder (relative path w/o domain, e.g. '/seinet')
$SERVER_ROOT = '/var/www/html';				//Full path to Symbiota project root folder E.g. /var/www/html/portalname
//Temp directory must be writable by Apache; it is highly recommended to set this to a path outside of the Apache DocumentRoot to avoid malicous file uploads; will use system default if not specified
$TEMP_DIR_ROOT = '';		//E.g. /var/www/temp/portalname
$LOG_PATH = $SERVER_ROOT . '/content/logs';					//Must be writable by Apache; will use <SYMBIOTA_ROOT>/content/logs if not specified

//Path to CSS files
$CSS_BASE_PATH = $CLIENT_ROOT . '/css';

//Path to user uploaded images files.  Used by tinyMCE. This is NOT for collection images. See section immediatly below for collection image location
$PUBLIC_MEDIA_UPLOAD_ROOT = '/content/imglib';

//the root for the collection image directory
$MEDIA_DOMAIN = '';				//Domain path to images, if different from portal. Ex. 'https://media01.symbiota.org/media/'
$MEDIA_ROOT_URL = '';			//URL path to images (This value is prepended to local image path when storing new media record)
$MEDIA_ROOT_PATH = '';			//Writable path to images, especially needed for downloading images

$STORAGE_DRIVER = 'local'; // Can be either 'local' or 's3'. s3 option requires 'Aws\S3\S3Client' composer lib installed

// Variables for s3 storage
$S3_MEDIA_BUCKET_NAME = ''; // Note if you are migrating to s3 from local then the bucket name should be the first part in your path.
$S3_REGION = '';
$S3_PUBLIC_ENDPOINT = ''; // Endpoint for showing assets to public. This could differ from the s3 endpoint depending on how things are setup.
$S3_ENDPOINT = ''; // Endpoint to the s3 instance. This is seperated from the public access end point as it may be an internal ip or apart of container network.
$S3_ACCESS_KEY_ID = ''; // S3 Credential ID
$S3_SECRET_ACCESS_KEY = ''; // S3 Credential Password
$S3_MEDIA_PATH = ''; // This can be blank. If you are supporting multiple portals with one s3 instance Recommendation is to split them into seperate buckets instead of at the path level in order to isolate the systems.

//Pixel width of web images
$IMG_WEB_WIDTH = 1400;
$IMG_TN_WIDTH = 200;
$IMG_LG_WIDTH = 3200;
$MEDIA_FILE_SIZE_LIMIT = 300000;		//Files above this size limit and still within pixel width limits will still be resaved w/ some compression
$IPLANT_IMAGE_IMPORT_PATH = '';		//Path used to map/import images uploaded to the iPlant image server (e.g. /home/shared/project-name/--INSTITUTION_CODE--/, the --INSTITUTION_CODE-- text will be replaced with collection's institution code)

//$USE_IMAGE_MAGICK = 0;		//1 = ImageMagick resize images, given that it's installed (faster, less memory intensive)
$TESSERACT_PATH = ''; 			//Needed for OCR function in the occurrence editor page
$NLP_LBCC_ACTIVATED = 0;
$NLP_SALIX_ACTIVATED = 0;

// Vouchervision OCR/Transcription
$VOUCHERVISION_API_KEY = ''; // Optional shared API key for VoucherVisionGO. Leave empty to require user-provided auth token.
$VOUCHERVISION_API_URL = 'https://vouchervision-go-738307415303.us-central1.run.app/'; // URL to the Vouchervision API server (note that this should be populated even if Symbiota is not using its own VV server). The current value points to the public VoucherVisionGO deployment hosted by the University of Michigan.
$HAS_GEMINI_CURL_BEEN_FIXED = false; // Set to true if the VoucherVisionGO server has been updated to use the Gemini API for authentication. See github issue: https://github.com/Gene-Weaver/VoucherVisionGO-client/issues/3
$API_ENCRYPTION_KEY= ''; // E.g., run php -r 'echo base64_encode(sodium_crypto_aead_xchacha20poly1305_ietf_keygen()), PHP_EOL;'

//Module activations
$OCCURRENCE_MOD_IS_ACTIVE = 1;
$FLORA_MOD_IS_ACTIVE = 1;
$KEY_MOD_IS_ACTIVE = 1;

//Configurations for publishing to GBIF
$GBIF_USERNAME = '';                //GBIF username which portal will use to publish
$GBIF_PASSWORD = '';                //GBIF password which portal will use to publish
$GBIF_ORG_KEY = '';                 //GBIF organization key for organization which is hosting this portal

//Misc variables
$DEFAULT_TAXON_SEARCH = 2;			//Default taxonomic search type: 1 = Any Name, 2 = Scientific Name, 3 = Family, 4 = Taxonomic Group, 5 = Common Name

$GOOGLE_MAP_KEY = '';				//Request from Google if Google Maps are desired. Leave empty for default Leaflet map.
$MAPBOX_API_KEY = '';
$MAP_THUMBNAILS = false;				//Display Static Map thumbnails within taxon profile, checklist, etc

$STORE_STATISTICS = 0;
$MAPPING_BOUNDARIES = '';			//Project bounding box; default map centering; (e.g. 42.3;-100.5;18.0;-127)
$ACTIVATE_GEOLOCATION = false;		//Activates HTML5 geolocation services in Map Search
$GOOGLE_ANALYTICS_KEY = '';			//Needed for setting up Google Analytics
$GOOGLE_ANALYTICS_TAG_ID = '';		//Needed for setting up Google Analytics 4 Tag ID
$RECAPTCHA_PUBLIC_KEY = '';			//Now called site key
$RECAPTCHA_PRIVATE_KEY = '';		//Now called secret key
$CAPTCHA_ENDPOINT = 0;              //Alternative to Google recaptcha.  Example Value: $CLIENT_ROOT . '/rpc/captcha.php';
$TAXONOMIC_AUTHORITIES = array('COL' => '', 'WoRMS' => '');		//List of taxonomic authority APIs to use in data cleaning and thesaurus building tools, concatenated with commas and order by preference; E.g.: array('COL'=>'', 'WoRMS'=>'', 'bryonames' => '', 'fdex'=>'', 'TROPICOS'=>'', 'EOL'=>'')
$QUICK_HOST_ENTRY_IS_ACTIVE = 0;   	//Allows quick entry for host taxa in occurrence editor
$GLOSSARY_EXPORT_BANNER = '';		//Banner image for glossary exports. Place in images/layout folder.
$DYN_CHECKLIST_RADIUS = 10;			//Controls size of concentric rings that are sampled when building Dynamic Checklist
$DISPLAY_COMMON_NAMES = 1;			//Display common names in species profile page and checklists displays
$ACTIVATE_DUPLICATES = 0;			//Activates Specimen Duplicate listings and support features. Mainly relavent for herabrium collections
$ACTIVATE_EXSICCATI = 0;			//Activates exsiccati fields within data entry pages; adding link to exsiccati search tools to portal menu is recommended
$ACTIVATE_GEOLOCATE_TOOLKIT = 0;	//Activates GeoLocate Toolkit located within the Processing Toolkit menu items
$SEARCH_BY_TRAITS = 0;				//Activates search fields for searching by traits (if trait data have been encoded): 0 = trait search off; any number of non-zeros separated by commas (e.g., '1,6') = trait search on for the traits with these id numbers in table tmtraits.
$CALENDAR_TRAIT_PLOTS = 0;			//Activates polar plots, in taxon profile, of the trait states listed: 0 = no plot; any number of non-zeros separated by commas (e.g., '1,6') = plots appear for the trait states with these id numbers (in table tmstates).

$ACTIVATE_PALEO = 0; 				//Activates Paleo management (e.g. Geological Context fields)
//$AUTH_PROVIDER = 'oid';           //Activate Third Party Authentication using openID Connect (Addiotnal paramters defined in auth_config.php).  Leave this commented out if not in use;
$IGSN_ACTIVATION = 0;
$WIKIPEDIA_TAXON_TAB = 1;			//Activates wikipedia tab on taxon profile page (wikiMedia API)
$OVERRIDE_DOWNLOAD_LOGIN_REQUIREMENT = 0;	//0 = Login required for downloading occurrence data (default), 1 = occurrence data download allowed without being logged in
$TAXON_AUTOCOMPLETE_INCLUDE_AUTHOR = 1;
$TAXON_AUTOCOMPLETE_INCLUDE_KINGDOM = 1;

$SEARCHABLE_CHARACTERS = '';			//List of characters that can be searched from the public search, separated by commas, e.g. '1,6'

//$SMTP_ARR = array('host'=>'','port'=>587,'username'=>'','password'=>'','timeout'=>60);  //Host is requiered, others are optional and can be removed

$RIGHTS_TERMS = array(
	'CC0 1.0 (Public-domain)' => 'https://creativecommons.org/publicdomain/zero/1.0/',
	'CC BY (Attribution)' => 'https://creativecommons.org/licenses/by/4.0/',
	'CC BY-NC (Attribution-Non-Commercial)' => 'https://creativecommons.org/licenses/by-nc/4.0/',
	'CC BY-NC-SA (Attribution-NonCommercial-ShareAlike)' => 'https://creativecommons.org/licenses/by-nc-sa/4.0/',
);

 // Should public users be able to create accounts?
$SHOULD_BE_ABLE_TO_CREATE_PUBLIC_USER = true;
// end Should public users be able to create accounts?

$SYMBIOTA_LOGIN_ENABLED = true;

$SHOULD_INCLUDE_CULTIVATED_AS_DEFAULT=false;
$SHOULD_PROTECT_CULTIVATED = false; // if true, taxa with locality security that have cultivation status === 1 will have recordSecurity set to 1 in the protectGlobalSpecies function
$AUTH_PROVIDER = 'oid';
$LOGIN_ACTION_PAGE = 'openIdAuth.php';
$SHOULD_USE_HARVESTPARAMS = false;
$THIRD_PARTY_OID_AUTH_ENABLED = false;

$SHOULD_USE_MINIMAL_MAP_HEADER = false;

$DATE_DEFAULT_TIMEZONE = NULL; // This should be set if server default timezone isn't populated correctly by deafult (e.g., $DATE_DEFAULT_TIMEZONE = 'America/Phoenix';)

$PRIVATE_VIEWING_ONLY = false; // Setting to true sets all content to be password protected besides below pages
$PRIVATE_VIEWING_OVERRIDES = ['/index.php', '/misc/contacts.php','/misc/aboutproject.php', '/profile/newprofile.php', '/profile/index.php'];  //These pages will always be accessible to public viewing.  Add to as needed.
$ENABLE_GLOBAL_CAPTCHA = false; // require all requests to have a session with a set CAPTCHA verification.
$CAPTCHA_VIEWING_OVERRIDES = [
  '/index.php',
  '/api*',
  '/includes/usagepolicy.php',
  '/sitemap.php',
  '/checklists*',
  '/games*',
  '/ident*',
  '/collections/datasets*',
  '/collections/exsiccati*',
  '/collections/individual*',
  '/collections/misc*',
  '/content/dwca*',
  '/projects*',
  '/taxa*',
  '/webservices/dwc/dwcapubhandler.php'
];  //These pages will always be accessible without CAPTCHA verification

// Creates Togglable Overlay for GeoJSON file
// Only Support with Leaflet Map
// Supports of an area with the following properties:
// filename : String - should be the name of the geoJSON located in the `content/geoJSON` directory.
// label : String - Short text label to describe the overlay toggle
// popup_template: String - Html string for what label should be generated on a GeoJSON feature. Will replace text like `[Property_name]` with a features property value if present
// template_properties: Array[String] - List of property names to used in popup generation
$GEO_JSON_LAYERS = [
 [
  'filename' => 'us_counties.geojson',
  'label' => 'U.S. Counties',
  'popup_template' => '<div>[NAME]</div>',
  'template_properties' => [
   'NAME',
  ]
 ],
];

// Toggles `strict-transport-security` header
// Do not turn off for production portals
$HTTPS_ONLY = true;
$USE_BCRYPT = true;

// Link to portal or organization donation page
$DONATE_LINK = '';

//Base code shared by all pages; leave as is
include_once('symbbase.php');
/* --DO NOT ADD ANY EXTRA SPACES BELOW THIS LINE-- */
