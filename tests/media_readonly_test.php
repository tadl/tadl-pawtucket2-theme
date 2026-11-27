<?php
/** Execute native-compatible download paths against synthetic records and files, without a database. */
error_reporting(E_ALL);
set_error_handler(static function ($severity, $message, $file, $line) {
	if (!(error_reporting() & $severity)) { return false; }
	throw new ErrorException($message, 0, $severity, $file, $line);
});
define('pString', 1); define('pInteger', 2);
define('__CA_ACL_READONLY_ACCESS__', 1);
$checks = 0;
function mediaReadCheck($condition, $message) {
	$GLOBALS['checks']++;
	if (!$condition) { throw new RuntimeException($message); }
}
class MediaReadConfig {
	public static array $details = [];
	function get($name) { return null; }
	function getAssoc($name) { return ['objects' => ['table' => 'ca_objects', 'options' => self::$details]]; }
}
class MediaReadRequest {
	public $config;
	public $user = null;
	public $allowed = true, $versions = ['original'];
	function __construct(public array $params, public bool $loggedIn) { $this->config = new MediaReadConfig(); }
	function isLoggedIn() { return $this->loggedIn; }
	function getParameter($name, $type) { return $this->params[$name] ?? null; }
}
class MediaReadResponse {}
class MediaReadView {
	public $vars = [];
	function setVar($name, $value) { $this->vars[$name] = $value; }
	function getVar($name) { return $this->vars[$name] ?? null; }
}
class FindController {
	public $request, $response, $view;
	public $rendered = null, $error = null;
	protected $opa_access_values = [1];
	function __construct(&$request, &$response, $paths = null) { $this->request = $request; $this->response = $response; $this->view = new MediaReadView(); }
	function render($path, $direct = false) { $this->rendered = $path; return true; }
	function postError($code, $message, $context) { $this->error = $message; }
}
class Downloadlog {
	function __construct() { throw new RuntimeException('Public downloads must never create a database logger.'); }
}
class ca_objects {
	static public $children = [], $access = 1;
	static public bool $bundleReadable = true, $deleted = false;
	function __construct(public $id = null) {}
	function load($id) { $this->id = $id; return true; }
	function isLoaded() { return (bool)$this->id; }
	function getPrimaryKey() { return $this->id; }
	function get($field, $options = []) { return ['access' => self::$access, 'deleted' => self::$deleted, 'idno' => 'SYN-'.$this->id, 'ca_objects.children.object_id' => self::$children][$field] ?? null; }
	function tableName() { return 'ca_objects'; }
	function getTypeID() { return 10; }
	function hasField($field) { return in_array($field, ['access', 'deleted'], true); }
	function isReadable($request, $bundle = null) { return self::$bundleReadable; }
	function checkACLAccessForUser($user) { return $GLOBALS['aclGranted'] ? 1 : 0; }
	function getRepresentations($versions, $sizes, $options) {
		mediaReadCheck($versions === ['original'] && $options === ['checkAccess' => [1]], 'ZIP must preserve native version/access selection.');
		$id = $this->id + 100;
		return [$id => ['representation_id' => $id, 'info' => ['original' => ['EXTENSION' => 'pdf'], 'original_filename' => 'synthetic.pdf']]];
	}
	function getHierarchyAncestors($id, $options) { return [$this->id]; }
}
class ca_object_representations {
	static public $access = 1;
	static public string $transcript = 'yes';
	function __construct(public $id) {}
	function get($name, $options = []) { return ['access' => self::$access, 'ca_objects.object_id' => [42], 'ca_object_representations.show_transcript' => self::$transcript][$name] ?? null; }
	function tableName() { return 'ca_object_representations'; }
	function getPrimaryKey() { return $this->id; }
	function hasField($field) { return in_array($field, ['access', 'deleted'], true); }
	function isReadable($request, $bundle = null) { return true; }
	function checkACLAccessForUser($user) { return $GLOBALS['aclGranted'] ? 1 : 0; }
	function getCaptionFileList() { return [['path' => $GLOBALS['mediaReadDirectory'].'/caption.vtt']]; }
	function getAnnotations($options = []) { return []; }
	function getMediaScale($field) { return null; }
	function getMediaPath($field, $version) { return $GLOBALS['mediaReadDirectory'].'/original-'.$this->id.'.pdf'; }
	function getMediaVersions($field) { return ['original']; }
	function getMediaInfo($field, $version = null, $key = null) {
		if ($key === 'MIMETYPE') { return 'application/pdf'; }
		return ['EXTENSION' => 'pdf', 'ORIGINAL_FILENAME' => 'synthetic.pdf'];
	}
}
class ca_attribute_values {
	function __construct(private int $id) {}
	function getPrimaryKey() { return in_array($this->id, [21, 22], true) ? $this->id : null; }
	function get($field) { return ['attribute_id' => 14, 'element_id' => $this->id, 'value_longtext2' => 'synthetic.pdf'][$field] ?? null; }
	function useBlobAsFileField($wrap) {}
	function useBlobAsMediaField($wrap) {}
	function getMediaVersions($field) { return ['original']; }
	function getMediaPath($field, $version) { return $this->getFilePath($field); }
	function getFilePath($field) { return $GLOBALS['mediaReadDirectory'].'/original-142.pdf'; }
}
class ca_attributes {
	function __construct(private int $id) {}
	function getPrimaryKey() { return $this->id; }
	function get($field) { return ['table_num' => 57, 'row_id' => 42, 'element_id' => 20][$field] ?? null; }
}
class ca_metadata_elements {
	function __construct(private int $id) {}
	function get($field) {
		return ['element_code' => [20 => 'attachment', 21 => 'file', 22 => 'media'][$this->id],
			'datatype' => [20 => 0, 21 => 15, 22 => 16][$this->id]][$field] ?? null;
	}
}
class Datamodel {
	static function getInstance($table, $cached = false) { return new $table(); }
	static function getTableName($number) { return $number === 57 ? 'ca_objects' : null; }
}
class ApplicationPluginManager {
	function hookDetailDownloadMediaObjectIDs($ids) { return $ids; }
	function hookDetailDownloadMediaFilePaths($paths) { return $paths; }
}
class ZipStream {
	public $files = [];
	function addFile($path, $name) { mediaReadCheck(is_readable($path), 'ZIP source must remain readable.'); $this->files[$path] = $name; }
}
function caGetDetailConfig() { return new MediaReadConfig(); }
function caGetDetailForType($table, $type = null) { return $table === 'ca_objects' ? 'objects' : null; }
function caACLIsEnabled($record, $options) { return $GLOBALS['aclEnabled']; }
function caSetPageCSSClasses($classes) {}
function caGetOption($names, $options, $default = null) { return $default; }
function caObjectsDisplayDownloadLink($request) { return $request->allowed; }
function caGetAvailableDownloadVersions($request, $mime) { return $request->versions; }
function caGetRepresentationDownloadFileName($table, $options) { return $options['idno'].'-'.$options['representation_id'].'.pdf'; }
function caEmbedMediaMetadataIntoFile($representation, $version) {
	// PDF originals do not support native image metadata embedding. This must not
	// make the archive cleanup delete the last original instead of a scratch file.
	if (!$GLOBALS['embedTemporary']) { return false; }
	$path = $GLOBALS['mediaReadDirectory'].'/embedded-'.$representation->id.'.pdf';
	copy($representation->getMediaPath('media', $version), $path);
	return $path;
}
function _t($message) { return $message; }
function mediaReadRejects($controller, $method, $message) {
	try {
		$controller->$method();
	} catch (TadlPublicNotFoundException $error) {
		mediaReadCheck($controller->rendered === null, $message);
		return;
	}
	throw new RuntimeException($message);
}

$mediaReadDirectory = sys_get_temp_dir().'/tadl-media-readonly-'.bin2hex(random_bytes(8));
$nativeFiles = ['lib/BaseSearchController.php','lib/MediaContentLocationIndexer.php','lib/Media/MediaViewerManager.php','lib/ApplicationPluginManager.php','controllers/FindController.php','helpers/printHelpers.php','helpers/exportHelpers.php','lib/Parsers/ZipStream.php'];
foreach ($nativeFiles as $file) {
	if (!is_dir(dirname($mediaReadDirectory.'/'.$file))) { mkdir(dirname($mediaReadDirectory.'/'.$file), 0700, true); }
	file_put_contents($mediaReadDirectory.'/'.$file, '<?php');
}
define('__CA_APP_DIR__', $mediaReadDirectory); define('__CA_LIB_DIR__', $mediaReadDirectory.'/lib');
require dirname(__DIR__).'/controllers/DetailController.php';
function mediaReadController($loggedIn, $extra = []) {
	$request = new MediaReadRequest($extra + ['object_id' => 42, 'representation_id' => 142, 'context' => 'objects', 'version' => 'original', 'exclude_ancestors' => 1], $loggedIn);
	$response = new MediaReadResponse(); return new DetailController($request, $response);
}
try {
	$aclEnabled = false;
	$aclGranted = false;
	foreach ([142, 143] as $id) { file_put_contents($mediaReadDirectory.'/original-'.$id.'.pdf', '%PDF-1.4 Synthetic original '.$id); }
	$hashes = [];
	foreach ([142, 143] as $id) { $hashes[$id] = hash_file('sha256', $mediaReadDirectory.'/original-'.$id.'.pdf'); }
	foreach ([false, true] as $loggedIn) {
		foreach ([false, true] as $embedTemporary) {
			foreach ([[], [43]] as $children) {
				ca_objects::$children = $children;
				$controller = mediaReadController($loggedIn); $controller->DownloadMedia();
				mediaReadCheck($controller->rendered === 'Details/download_file_binary.php', 'Anonymous and staff archive/single downloads must remain available.');
				$zip = $controller->view->getVar('zip_stream');
				mediaReadCheck($children ? $zip instanceof ZipStream && count($zip->files) === 2 : !$zip && is_readable($controller->view->getVar('archive_path')), 'Native ZIP versus single-file selection changed.');
				unset($controller);
				foreach ($hashes as $id => $hash) {
					mediaReadCheck(is_file($mediaReadDirectory.'/original-'.$id.'.pdf') && hash_file('sha256', $mediaReadDirectory.'/original-'.$id.'.pdf') === $hash, 'ZIP cleanup must never delete or change an original, including non-embeddable PDFs.');
				}
			}
			$controller = mediaReadController($loggedIn); $controller->DownloadRepresentation();
			mediaReadCheck($controller->rendered === 'Details/object_representation_download_binary.php', 'Individual native representation downloads must remain available.');
			mediaReadCheck(is_readable($controller->view->getVar('version_path')) && str_ends_with($controller->view->getVar('version_download_name'), '.pdf'), 'Native representation path/name missing.');
			unset($controller);
		}
		foreach (['object', 'representation', 'version', 'permission'] as $denied) {
			$controller = mediaReadController($loggedIn);
			ca_objects::$access = $denied === 'object' ? 0 : 1;
			ca_object_representations::$access = $denied === 'representation' ? 0 : 1;
			if ($denied === 'version') { $controller->request->versions = []; }
			if ($denied === 'permission') { $controller->request->allowed = false; }
			$controller->DownloadRepresentation();
			mediaReadCheck($controller->rendered === null, 'Download read-only change must preserve native access/version/permission rejection.');
		}
		ca_objects::$access = ca_object_representations::$access = 1;
	}
	foreach (['DownloadAttributeFile' => [21, 'file'], 'DownloadAttributeMedia' => [22, 'media']] as $method => [$value, $element]) {
		MediaReadConfig::$details = [];
		$with_value = ['value_id' => $value];
		mediaReadRejects(mediaReadController(false, $with_value), $method, 'Metadata downloads start disabled.');
		MediaReadConfig::$details['allowDownloadForMetadataElements'] = [$element];
		$controller = mediaReadController(false, $with_value);
		$controller->$method();
		mediaReadCheck($controller->rendered === 'bundles/download_file_binary.php' && $controller->view->getVar('archive_name') === 'synthetic.pdf', 'An approved readable field keeps its download.');
		ca_objects::$bundleReadable = false;
		mediaReadRejects(mediaReadController(false, $with_value), $method, 'Metadata downloads respect bundle permissions.');
		ca_objects::$bundleReadable = true;
		ca_objects::$deleted = true;
		mediaReadRejects(mediaReadController(false, $with_value), $method, 'Deleted records have no downloadable metadata.');
		ca_objects::$deleted = false;
		$aclEnabled = true;
		mediaReadRejects(mediaReadController(false, $with_value), $method, 'Metadata downloads respect Pawtucket item ACLs.');
		$aclEnabled = false;
	}
	foreach (['ShareForm', 'SendShare'] as $method) {
		mediaReadRejects(mediaReadController(false, ['tablename' => 'ca_objects', 'item_id' => 42]), $method, 'Sharing stays disabled.');
	}
	foreach (['GetAnnotations', 'GetTimebasedRepresentationAnnotationList'] as $method) {
		MediaReadConfig::$details = [];
		mediaReadRejects(mediaReadController(false), $method, 'Public annotations start disabled.');
		MediaReadConfig::$details['enableAnnotations'] = true;
		$controller = mediaReadController(false);
		$controller->$method();
		mediaReadCheck($controller->rendered !== null, 'Public annotation views can be enabled.');
	}
	file_put_contents($mediaReadDirectory.'/caption.vtt', "WEBVTT\n");
	$controller = mediaReadController(false);
	$controller->DownloadVTT();
	mediaReadCheck($controller->view->getVar('archive_name') === 'transcript.vtt', 'A published transcript keeps its download.');
	ca_object_representations::$transcript = 'no';
	mediaReadRejects(mediaReadController(false), 'DownloadVTT', 'Download requires an explicitly published transcript.');
	echo "Media read-only paths passed: {$checks} assertions (representation and metadata downloads, annotations, transcripts, and publication controls).\n";
} finally {
	$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($mediaReadDirectory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
	foreach ($files as $file) { $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname()); }
	rmdir($mediaReadDirectory);
}
