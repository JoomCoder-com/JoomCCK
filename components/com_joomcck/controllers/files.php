<?php

/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

use Joomla\CMS\Factory;
use Joomla\String\StringHelper;

defined('_JEXEC') or die();
if(!defined('DS'))
	define('DS', DIRECTORY_SEPARATOR);

jimport('mint.resizeimage');
jimport('mint.mvc.controller.admin');
class JoomcckControllerFiles extends MControllerAdmin
{

    public function __construct($config = array())
    {
        parent::__construct($config);

        if (!$this->input) {
            $this->input = \Joomla\CMS\Factory::getApplication()->input;
        }
    }

    public function download()
    {


        $return = Url::get_back('return');
        $params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');

        $files    = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
        $field_id = $this->input->getInt('fid');
        if (!$field_id) {
	        Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CERRNOFILEID'), 'warning');

            $this->setRedirect($return);

            return;
        }

        \Joomla\CMS\Table\Table::addIncludePath(JPATH_COMPONENT_ADMINISTRATOR . 'tables/field.php');
        $field_table = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
        $field_table->load($field_id);
        if (!$field_table->id) {
	        Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CERRNOFILEID'), 'warning');
            $this->setRedirect($return);

            return;
        }

        $field_path = JPATH_ROOT . '/components/com_joomcck/fields' . DIRECTORY_SEPARATOR . $field_table->field_type . DIRECTORY_SEPARATOR . $field_table->field_type . '.php';
        if (!is_file($field_path)) {
	        Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CERRNOFILEDFILE'), 'warning');
            $this->setRedirect($return);

            return;
        }

        $record_id = $this->input->getInt('rid');
        if (!$record_id) {
	        Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CERRNORECORDID'), 'warning');
            $this->setRedirect($return);

            return;
        }

        $record_model = MModelBase::getInstance('Record', 'JoomcckModel');
        $record       = $record_model->getItem($record_id);
        if (!$record->id) {

	        Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CERRNORECORD'), 'warning');
	        $this->setRedirect($return);

            return;
        }

        $values  = json_decode($record->fields, TRUE);
        $default = @$values[$field_id];

        require_once $field_path;

        $classname = 'JFormFieldC' . ucfirst($field_table->field_type);

        if (!class_exists($classname)) {
	        Factory::getApplication()->enqueueMessage( \Joomla\CMS\Language\Text::_('CCLASSNOTFOUND') . ': ' . $classname, 'warning');
            $this->setRedirect($return);

            return;
        }

        $fieldclass = new $classname($field_table, $default);

        if (!$this->_canDownloadFrom($record, $fieldclass)) {
            Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
            $this->setRedirect($return);

            return;
        }

        if (!method_exists($fieldclass, 'onBeforeDownload')) {
	        Factory::getApplication()->enqueueMessage( \Joomla\CMS\Language\Text::_('CERRCANNOTPROCESSFILE'), 'warning');
            $this->setRedirect($return);

            return;
        }

        $fieldclass->onBeforeDownload($record, $this->input->get('fidx', 0), 0);

        if ($fieldclass->getErrors()) {
	        Factory::getApplication()->enqueueMessage( implode("</li><li>", $fieldclass->getErrors()), 'warning');
            $this->setRedirect($return);

            return;
        }

        if ($this->input->get('id', 0) || $this->input->get('file')) {
            $id = $this->input->get('id', 0);
            if ($id) {
                $files->load($id);
            } else {
                $files->load(
                    array(
                        'filename' => $this->input->get('file')
                    )
                );
            }

            // The access and payment checks above were made for this record and field, so the
            // file must belong to them.
            if (!$files->id || (int) $files->record_id !== (int) $record->id
                || ($files->field_id && (int) $files->field_id !== (int) $field_id)) {
                Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
                $this->setRedirect($return);

                return;
            }

            $subfolder = $fieldclass->params->get('params.subfolder', $files->ext);
            $download_file = JoomcckUploads::path($files->fullpath, $subfolder);
            if (!$download_file || !is_file($download_file)) {

	            Factory::getApplication()->enqueueMessage( \Joomla\CMS\Language\Text::_('CERRNOFILEHDD'), 'warning');
                $this->setRedirect($return);

                return;
            }
            $files->hit();
        } else {
            $value     = $fieldclass->__get('value');
            $fileslist = (array) (isset($value['files']) ? $value['files'] : $value);
            if (!$fileslist) {
	            Factory::getApplication()->enqueueMessage( \Joomla\CMS\Language\Text::_('CERRNOFILEHDD'), 'warning');

                $this->setRedirect($return);

                return;
            }

            // Only files that were really uploaded for this field, found by their row: the record
            // of an older version may hold posted paths.
            $add = array();
            foreach ($fileslist as $file) {
                if (!is_array($file) || empty($file['id']) || empty($file['filename'])) {
                    continue;
                }

                $row = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
                if (!$row->load(array('id' => (int) $file['id'], 'filename' => (string) $file['filename']))
                    || ((int) $row->field_id && (int) $row->field_id !== (int) $field_id)) {
                    continue;
                }

                $path = JoomcckUploads::path($row->fullpath, $fieldclass->params->get('params.subfolder', $row->ext));
                if ($path && is_file($path)) {
                    $name = basename(str_replace('\\', '/', (string) $row->realname));
                    $add[isset($add[$name]) ? $row->id . '_' . $name : $name] = $path;
                }
            }

            if (!$add) {
                Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CERRNOFILEHDD'), 'warning');
                $this->setRedirect($return);

                return;
            }

            // A private name in the temporary folder; the archive is deleted when it has been sent.
            $zip_filename = Factory::getApplication()->get('tmp_path') . DIRECTORY_SEPARATOR . 'joomcck_' . bin2hex(random_bytes(16)) . '.zip';
            register_shutdown_function(static function () use ($zip_filename) {
                if (is_file($zip_filename)) {
                    @unlink($zip_filename);
                }
            });

            $zipper = new ZipArchive();
            if ($zipper->open($zip_filename, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('CERRNOFILEHDD'), 'warning');
                $this->setRedirect($return);

                return;
            }

            foreach ($add as $name => $path) {
                $zipper->addFile($path, $name);
            }

            $zipper->close();

            $files->realname = strtolower(sprintf('UNPACK_FIRST_%s.zip', $record->title));
            $files->size     = filesize($zip_filename);

            $download_file = $zip_filename;
        }

        $browser = @$_SERVER['HTTP_USER_AGENT'];

        if (@preg_match('/Opera(/| )([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'OPERA';
        } elseif (@preg_match('/MSIE ([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'IE';
        } elseif (@preg_match('/OmniWeb/([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'OMNIWEB';
        } elseif (@preg_match('/(Konqueror/)(.*)/iU', $browser)) {
            $browser = 'KONQUEROR';
        } elseif (@preg_match('/Mozilla/([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'MOZILLA';
        } else {
            $browser = 'OTHER';
        }

        $safeFilename = str_replace(['"', "\r", "\n"], '', basename($files->realname));
        header('Content-Type: ' . (($browser == 'IE' || $browser == 'OPERA') ? 'application/octetstream' : 'application/octet-stream'));
        header('Expires: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Content-Transfer-Encoding: binary');
        header('Content-Length: ' . (int)$files->size);
        header('Content-Encoding: none');
        header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        if ($browser == 'IE') {
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0', TRUE);
            header('Pragma: public', TRUE);
        }


        $this->_readfileChunked($download_file);

        exit();
    }

    /**
     * May the current user have the files of this record? Its author, and whoever can open the
     * record. When it is unpublished, hidden or expired, also those who still get a link to its
     * files, as long as the record is in one of their access levels: moderators who publish
     * records or read the audit log, Super Users, and buyers of the file.
     */
    private function _canDownloadFrom($record, $fieldclass)
    {
        $type    = ItemsStore::getType($record->type_id);
        $section = ItemsStore::getSection($record->section_id);

        if (MECAccess::allowRecordView($record, $type, $section)) {
            return true;
        }

        $user = Factory::getApplication()->getIdentity();

        if ($user->get('id') && $record->user_id == $user->get('id')) {
            return true;
        }

        if (!$user->get('id') || empty($type->id) || empty($section->id)
            || !in_array($record->access, $user->getAuthorisedViewLevels())) {
            return false;
        }

        return $user->authorise('core.admin', 'com_joomcck')
            || MECAccess::allowPublish($record, $type, $section)
            || MECAccess::allowAuditLog($section)
            || (method_exists($fieldclass, 'isBuyer') && $fieldclass->isBuyer($record));
    }

    function _readfileChunked($filename)
    {
        $chunksize = 1 * (1024 * 1024); // how many bytes per chunk
        $handle    = fopen($filename, 'rb');
        while (!feof($handle)) {
            $buffer = fread($handle, $chunksize);
            echo $buffer;
            ob_flush();
            flush();
        }

        return fclose($handle);
    }


    public function download_attach()
    {
        $user = Factory::getApplication()->getIdentity();
        if (!$user->get('id')) {
            Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('JGLOBAL_YOU_MUST_LOGIN_FIRST'), 'warning');
            return;
        }

        $params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');

        $files = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
        if ($id = $this->input->getInt('id', 0)) {
            $files->load($id);
        }
        if (!$files->id) {
	        Factory::getApplication()->enqueueMessage( \Joomla\CMS\Language\Text::_('CERRNOFILEID'), 'warning');
            return;
        }

        if (!$this->_canReadCommentFile($files, $user)) {
            Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'), 'warning');
            return;
        }

        $download_file = JoomcckUploads::path($files->fullpath, 'comment');
        if (!$download_file || !is_file($download_file)) {
	        Factory::getApplication()->enqueueMessage( \Joomla\CMS\Language\Text::_('CERRNOFILEHDD'), 'warning');
            return;
        }

        $browser = $_SERVER['HTTP_USER_AGENT'];

        if (@preg_match('/Opera(/| )([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'OPERA';
        } elseif (@preg_match('/MSIE ([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'IE';
        } elseif (@preg_match('/OmniWeb/([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'OMNIWEB';
        } elseif (@preg_match('/(Konqueror/)(.*)/iU', $browser)) {
            $browser = 'KONQUEROR';
        } elseif (@preg_match('/Mozilla/([0-9].[0-9]{1,2})/iU', $browser)) {
            $browser = 'MOZILLA';
        } else {
            $browser = 'OTHER';
        }

        $safeFilename = str_replace(['"', "\r", "\n"], '', basename($files->realname));
        header('Content-Type: ' . (($browser == 'IE' || $browser == 'OPERA') ? 'application/octetstream' : 'application/octet-stream'));
        header('Expires: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Content-Transfer-Encoding: binary');
        header('Content-Length: ' . (int)$files->size);
        header('Content-Encoding: none');
        header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Pragma: no-cache');

        if ($browser == 'IE') {
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0', TRUE);
            header('Pragma: public', TRUE);
        }

        $files->hit();
        $this->_readfileChunked($download_file);

        exit();
    }

    /**
     * A comment attachment may be downloaded by whoever can read the comment it is attached
     * to: same rules as the comment list (models/comments.php).
     */
    private function _canReadCommentFile($file, $user)
    {
        $levels = $user->getAuthorisedViewLevels();
        $uid    = (int) $user->get('id');

        // Comments keep their attachments as JSON (tables/files.php prepareSave()); the file's
        // own record_id is not reliable for comment attachments.
        $db  = Factory::getDbo();
        $id  = (int) $file->id;
        $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from('#__js_res_comments')
            ->where('(attachment LIKE ' . $db->quote('%"id":"' . $id . '"%') . ' OR attachment LIKE ' . $db->quote('%"id":' . $id . ',%') . ')'));

        foreach ($db->loadObjectList() as $comment) {
            $record = ItemsStore::getRecord((int) $comment->record_id);
            if (empty($record->id)) {
                continue;
            }

            $type  = ItemsStore::getType($record->type_id);
            $moder = MECAccess::allowCommentModer($type, $record);

            if ($moder) {
                return true;
            }

            if (!MECAccess::allowRecordView($record, $type, ItemsStore::getSection($record->section_id))) {
                continue;
            }

            $author = $comment->user_id > 0 && $comment->user_id == $uid;

            if (!$author && (!$comment->published || !in_array($comment->access, $levels))) {
                continue;
            }

            if ($comment->private && !$author
                && !in_array($type->params->get('comments.comments_hide_access'), $levels)
                && !($record->user_id > 0 && $record->user_id == $uid && $type->params->get('comments.comments_hide_access_author'))) {
                continue;
            }

            return true;
        }

        return false;
    }
    public function upload()
    {
        if (!\Joomla\CMS\Session\Session::checkToken('request')) {
            echo json_encode(['error' => 1, 'msg' => \Joomla\CMS\Language\Text::_('JINVALID_TOKEN')]);
            \Joomla\CMS\Factory::getApplication()->close();
            return;
        }

        $user = \Joomla\CMS\Factory::getApplication()->getIdentity();
        if (!$user->get('id')) {
            echo json_encode(['error' => 1, 'msg' => \Joomla\CMS\Language\Text::_('JGLOBAL_YOU_MUST_LOGIN_FIRST')]);
            \Joomla\CMS\Factory::getApplication()->close();
            return;
        }

        $loader = new Flow\Autoloader();
        $loader->autoload('vendors\flow\php\src\Flow\ConfigInterface');
        $loader->autoload('vendors\flow\php\src\Flow\Config');
        $loader->autoload('vendors\flow\php\src\Flow\RequestInterface');
        $loader->autoload('vendors\flow\php\src\Flow\Request');
        $loader->autoload('vendors\flow\php\src\Flow\Basic');
        $loader->autoload('vendors\flow\php\src\Flow\File');

        $config = new Flow\Config();
        $config->setTempDir(JPATH_ROOT . '/tmp/chunks');

        if (!is_dir($config->getTempDir())) {
            \Joomla\Filesystem\Folder::create($config->getTempDir());
        }

        if($this->input->getInt('iscomment')){
            // For comments the request's field_id is the id of the commented record.
            $record = ItemsStore::getRecord($this->input->getInt('field_id'));
            if (!MECAccess::allowCommentAdd($record)
                || !in_array(ItemsStore::getType($record->type_id)->params->get('comments.comment_attach'), $user->getAuthorisedViewLevels())) {
                $this->_refuseUpload();
                return;
            }
            $type = ItemsStore::getType($record->type_id);
            $this->input->set('record_id', (int) $record->id);
            $this->input->set('section_id', (int) $record->section_id);
            $this->input->set('type_id', (int) $record->type_id);

            $field = new stdClass();
            $field->id = $this->input->getInt('field_id');
            $field->field_type = 'comment';
            $field->params = new \Joomla\Registry\Registry([
                "params" => [
                    "file_formats" => $type->params->get('comments.comments_allowed_formats'),
                    "max_size" => $type->params->get('comments.comments_attachment_max')
                ]
            ]);
        } else {
            $field = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
            $field->load($this->input->getInt('field_id'));
            if (!$field->id) {
                echo json_encode(['error' => 1, 'msg' => 'Cannot load field configuration']);
                \Joomla\CMS\Factory::getApplication()->close();
                return;
            }
            $field->params = new \Joomla\Registry\Registry((string)$field->params);

            if (!$this->_canUploadToField($field, $user)) {
                $this->_refuseUpload();
                return;
            }
        }


        $request = new Flow\Request();

        $max_upload =  $field->params->get('params.max_size', 2);
        $max_post     = $this->_convert_size(ini_get('post_max_size'));
        $memory_limit = $this->_convert_size(ini_get('memory_limit'));

		// convert upload to Bytes
	    $max_upload = $max_upload * 1024 * 1024;

        $limit        = min($max_upload, $max_post, $memory_limit);
	    // convert upload to MB
	    $limit_mb = $limit / (1024 * 1024);

        if ($limit < $request->getTotalSize()) {
            echo json_encode(['error' => 1, 'msg' => 'Size is bigger than: ' . $limit_mb . 'MB']);
            \Joomla\CMS\Factory::getApplication()->close();
            return;
        }

        // The name comes from the browser: keep only its last part, without markup characters.
        $parts    = explode('/', str_replace('\\', '/', urldecode((string) $request->getFileName())));
        $filename = end($parts);
        $filename = trim(preg_replace('/[\x00-\x1F\x7F<>"]/', '', $filename));
        $ext  = StringHelper::strtolower(pathinfo($filename,PATHINFO_EXTENSION));
		$allowedExts =  StringHelper::strtolower($field->params->get('params.file_formats', 'zip, jpg, png, jpeg, gif, txt, md, bmp'));
        $exts    = explode(',', str_replace(' ', '', $allowedExts));

        if (!in_array($ext, $exts)) {
            echo json_encode(['error' => 1, 'msg' => 'Not allowed extension: ' . htmlspecialchars($ext, ENT_QUOTES, 'UTF-8') . '. Allowed: ' . implode(', ', $exts)]);
            \Joomla\CMS\Factory::getApplication()->close();
            return;
        }

        // Block dangerous extensions that could execute on server
        if (!JoomcckUploads::isAllowedName($filename)) {
            echo json_encode(['error' => 1, 'msg' => 'File type not permitted for security reasons']);
            \Joomla\CMS\Factory::getApplication()->close();
            return;
        }


        $time = time();
        $upload_name = $time . "_" . md5($user->get('id') . $request->getIdentifier() . $filename . $request->getTotalSize()) . "." . $ext;
        $src = JPATH_ROOT . '/tmp/' . $upload_name;

        if (Flow\Basic::save($src, $config, $request)) {
            $save = $this->savefile($filename, $src, $upload_name, $field);
            if ($save['id']) {
                \Joomla\Filesystem\File::delete($src);
                if($this->input->getInt('record_id') && !$this->input->getInt('iscomment')) {
                    $record = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');
                    $record->load($this->input->getInt('record_id'));
                    if($record->id) {
                        $fields = json_decode($record->fields, TRUE);
                        $fields[$field->id][] = $save;
                        $record->fields = json_encode($fields);
                        $record->store();

                        $rv = \Joomla\CMS\Table\Table::getInstance('Record_values', 'JoomcckTable');
                        $rv->store_value($save['realname'], NULL, $record, $field);

                        $file_table = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
                        $file_table->load($save['id']);
                        $file_table->saved = 1;
                        $file_table->store();
                    }
                }
            }
        } else {
            echo json_encode(['error' => 2, 'msg' => 'Could not save uploaded file']);
            \Joomla\CMS\Factory::getApplication()->close();
            return;
        }

        echo json_encode($save);

        \Joomla\CMS\Factory::getApplication()->close();
    }

    /**
     * May this user upload a file to this field, for the record named in the request?
     *
     * The file is added to the record at once, so an existing record must be one the user may
     * edit (same rule as saving its form). A new record has no id yet: the user must be allowed
     * to fill in the field.
     */
    private function _canUploadToField($field, $user)
    {
        $path  = JPATH_ROOT . '/components/com_joomcck/fields/' . $field->field_type . '/' . $field->field_type . '.php';
        $class = 'JFormFieldC' . ucfirst($field->field_type);

        if ((int) $field->published !== 1 || !is_file($path)) {
            return false;
        }

        require_once $path;

        if (!is_subclass_of($class, 'CFormFieldUpload')) {
            return false;
        }

        $levels    = $user->getAuthorisedViewLevels();
        $record_id = $this->input->getInt('record_id');

        if (!$record_id) {
            return in_array($field->params->get('core.field_submit_access', 1), $levels);
        }

        $record = ItemsStore::getRecord($record_id);
        if (empty($record->id) || (int) $record->type_id !== (int) $field->type_id) {
            return false;
        }

        $type    = ItemsStore::getType($record->type_id);
        $section = ItemsStore::getSection($record->section_id);

        if (!MECAccess::allowEdit($record, $type, $section) && !MECAccess::hasEditKey($record, $type)) {
            return false;
        }

        $this->input->set('record_id', (int) $record->id);
        $this->input->set('section_id', (int) $record->section_id);
        $this->input->set('type_id', (int) $record->type_id);

        return in_array($field->params->get('core.field_edit_access', 1), $levels);
    }

    private function _refuseUpload()
    {
        echo json_encode(['error' => 1, 'msg' => \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR')]);
        \Joomla\CMS\Factory::getApplication()->close();
    }

    public function savefile($realname, $src, $upload_name, $field)
    {
        $params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');

        $time = time();
        $date = date($params->get('folder_format', 'Y-m'), $time);
        $ext  = StringHelper::strtolower(pathinfo($realname,PATHINFO_EXTENSION));
        $subfolder     = $field->params->get('params.subfolder', $field->field_type);

        $dest  = JPATH_ROOT . DIRECTORY_SEPARATOR . $params->get('general_upload') . DIRECTORY_SEPARATOR . $subfolder . DIRECTORY_SEPARATOR;
        $index = '<html><body></body></html>';
        if (!is_dir($dest)) {
            \Joomla\Filesystem\Folder::create($dest, 0755);
            \Joomla\Filesystem\File::write($dest . DIRECTORY_SEPARATOR . 'index.html', $index);
        }

        $dest .= $date . DIRECTORY_SEPARATOR;
        if (!is_dir($dest)) {
            \Joomla\Filesystem\Folder::create($dest, 0755);
            \Joomla\Filesystem\File::write($dest . DIRECTORY_SEPARATOR . 'index.html', $index);
        }
        $dest .= $upload_name;

        if (!\Joomla\Filesystem\File::copy($src, $dest)) {
            return FALSE;
        }

        $data = array(
            'id'         => NULL,
            'filename'   => $upload_name,
            'realname'   => $realname,
            'section_id' => $this->input->getInt('section_id'),
            'record_id'  => $this->input->getInt('record_id'),
            'type_id'    => $this->input->getInt('type_id'),
            'field_id'   => $this->input->getInt('field_id'),
            'ext'        => $ext,
            'fullpath'   =>\Joomla\Filesystem\Path::clean($date . DIRECTORY_SEPARATOR . $upload_name, '/'),
            'size'       => filesize($src)
        );

        if (in_array(
            strtolower($ext),
            array(
                'jpg',
                'jpeg',
                'png',
                'gif',
                'bmp'
            )
        )) {
            $size = @getimagesize(Joomla\Filesystem\Path::clean($dest));

            if ($size && !empty($size)) {
                $data['width']  = $size[0];
                $data['height'] = $size[1];
            }

            $session = \Joomla\CMS\Factory::getSession();
            $width   = (int) $session->get('width', FALSE, $this->input->get('key'));
            $height  = (int) $session->get('height', FALSE, $this->input->get('key'));


            if ($width && $height && ($width < (int) @$size[0] || $height < (int) @$size[1])) {
                $resizer          = new JS_Image_Resizer($dest);
                $resizer->quality = 100;
                $resizer->resize_limitwh($width, $height, $dest);
                $resizer->close();

                @chmod($dest, 0644);
            }


            if (
                function_exists('exif_read_data') && in_array(
                    strtolower($ext),
                    array(
                        'jpg',
                        'jpeg',
                        'ttf'
                    )
                )
            ) {
                $metadata       = @exif_read_data(Joomla\Filesystem\Path::clean($src));
                $data['params'] = json_encode($metadata);
            }
        }

        if (in_array(
            strtolower($ext),
            array(
                'mp3'
            )
        )) {
            $data['params'] = $this->_getID3(Joomla\Filesystem\Path::clean($src));
        }

        $table = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
        $table->load(array('filename' => $upload_name));
        if (!$table->id) {
            $table->save($data);
        }

        $data['id'] = $table->id;
        return $data;
    }

    public function uploadremove()
    {
        $app  = \Joomla\CMS\Factory::getApplication();
        // Anti-CSRF: no in-component UI calls this task, so requiring a token
        // breaks no legitimate flow while closing the CSRF vector against an
        // admin victim (the login/owner check below would otherwise allow it).
        if (!\Joomla\CMS\Session\Session::checkToken('request')) {
            echo json_encode(array('success' => 0, 'msg' => \Joomla\CMS\Language\Text::_('JINVALID_TOKEN')));
            $app->close();
            return;
        }
        $user = $app->getIdentity();
        if (!$user->get('id')) {
            echo json_encode(array('success' => 0, 'msg' => \Joomla\CMS\Language\Text::_('JGLOBAL_YOU_MUST_LOGIN_FIRST')));
            $app->close();
            return;
        }

        $filename = $this->input->get('filename');

        $files_table  = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
        $field_table  = \Joomla\CMS\Table\Table::getInstance('Field', 'JoomcckTable');
        $record_table = \Joomla\CMS\Table\Table::getInstance('Record', 'JoomcckTable');

        $files_table->load(
            array(
                'filename' => $filename
            )
        );


        $field_table->load($files_table->field_id);
        $field_params = new \Joomla\Registry\Registry($field_table->params);
        $record_table->load($files_table->record_id);

        // A logged-in user may only remove files attached to a saved record they
        // own (or that they may moderate). Unsaved/unlinked temp files belong to
        // the current submission flow and are handled below.
        if ($files_table->record_id && $files_table->saved && $record_table->user_id != $user->get('id') && !MECAccess::isAdmin()) {
            echo json_encode(array('success' => 0, 'msg' => \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR')));
            $app->close();
            return;
        }

        // An unsaved file is only its uploader's to remove.
        if (!$files_table->id || (!$files_table->saved && (int) $files_table->user_id !== (int) $user->get('id') && !MECAccess::isAdmin())) {
            echo json_encode(array('success' => 0, 'msg' => \Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR')));
            $app->close();
            return;
        }

        $type = ItemsStore::getType($files_table->type_id);

        $params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
        // 		$time = substr($filename, 0, strpos($filename, '_'));
        // 		$date = date($params->get('folder_format'), $time);
        $ext = pathinfo($filename,PATHINFO_EXTENSION);
        $id  = str_replace('.' . $ext, '', $filename);

        $subfolder      = $field_params->get('params.subfolder', $field_table->field_type);
        $full_file_path = JoomcckUploads::path($files_table->fullpath, $subfolder);


        $out = array(
            'success' => is_file($full_file_path) ? 1 : 2
        );

        if (is_file($full_file_path)) {
            \Joomla\Filesystem\File::delete($full_file_path);
        }

        if (!$files_table->record_id || !$files_table->saved) {
            // Unlinked/unsaved temp file — hard delete is safe, nothing to audit.
            $files_table->delete();
        } else {
            $file_snapshot = $files_table->getProperties();
            $files_table->markDeleted($files_table->id);

            if ($type->params->get('audit.audit_log') && $type->params->get('audit.al27.on')) {
                $data             = $record_table->id ? $record_table->getProperties() : array();
                $data['file']     = $file_snapshot;
                $data['field']    = $field_table->label;
                $data['field_id'] = $field_table->id;
                ATlog::log($data, ATlog::REC_FILE_DELETED, 0, $files_table->field_id);
            }
        }
        $out['id'] = $id;
        if ($out['success'] > 0 && $record_table->id && $files_table->saved) {
            $fields = json_decode($record_table->fields, TRUE);

            if (isset($fields[$field_table->id])) {
                $files = &$fields[$field_table->id];
                if (isset($fields[$field_table->id]['files'])) {
                    $files = &$fields[$field_table->id]['files'];
                }

                if (isset($fields[$field_table->id]['uploads'])) {
                    $files = &$fields[$field_table->id]['uploads'];
                }

                foreach ($files as $key => &$file) {
                    if ($file['id'] == $files_table->id) {
                        unset($files[$key]);
                        break;
                    }
                }

                $record_table->fields = json_encode($fields);
                $record_table->store();
            }
        }

        echo json_encode($out);

        \Joomla\CMS\Factory::getApplication()->close();
    }

    public function show()
    {
        $files   = \Joomla\CMS\Table\Table::getInstance('Files', 'JoomcckTable');
        $id      = $this->input->getInt('id', 0);
        $folder  = $this->input->getString('fldr', '');
        $user_id = $this->input->getInt('user_id', 0);
        if ($id) {
            $files->load($id);
        }
        if (!$files->id || !JoomcckUploads::isPlainPath($folder) || !$user_id) {
            $thumb = JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'images/notfound.jpg';
        } else {
            $files->views += 1;
            $files->store();

            $data       = explode('_', $files->filename);
            $params     = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
            $thumb_name = $this->input->get('file_key');
            $path       = JPATH_ROOT . DIRECTORY_SEPARATOR . 'images/joomcck_thumbs' . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR;
            $path .= (int) $user_id . DIRECTORY_SEPARATOR;
            $thumb = $path . $thumb_name . '.' . $files->ext;

            //$thumb      = JPATH_ROOT . DIRECTORY_SEPARATOR . \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck')->get('general_upload') . DIRECTORY_SEPARATOR . 'thumbs_cache' . DIRECTORY_SEPARATOR . date($params->get('folder_format', 'Y-m'), $data[0]) . DIRECTORY_SEPARATOR . $thumb_name . '.' . $files->ext;

            if (!is_file($thumb)) {
                $thumb = JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'images/notfound.jpg';
            }
        }

        if (strtolower($files->ext) == 'jpg') {
            $files->ext = 'jpeg';
        }

		header_remove();
	    header("Content-Type: image/" . strtolower($files->ext));
        header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 200000) . ' GMT');
        header("Pragma: public"); // required
        header("Cache-Control: must-revalidate, post-check=0, pre-check=0");

        echo readfile($thumb);
        exit();
    }

    private function _getID3($mp3)
    {
        if (function_exists('id3_get_tag')) {
            $version = id3_get_version($mp3);
            $genres  = id3_get_genre_list();
            $tags    = id3_get_tag($mp3);

            $genre = preg_replace("/^[^0-9]*$/", "", @$tags['genre']);
            $genre = !empty($genres[$genre]) ? $genres[$genre] : @$tags['genre'];

            $data = array(
                "song"   => @$tags['title'],
                "artist" => @$tags['artist'],
                "album"  => @$tags['album'],
                "year"   => @$tags['year'],
                "track"   => @$tags['track'],
                "genre"  => $genre
            );

            return json_encode($data);
        }

        $genre_arr = array(
            "Blues",
            "Classic Rock",
            "Country",
            "Dance",
            "Disco",
            "Funk",
            "Grunge",
            "Hip-Hop",
            "Jazz",
            "Metal",
            "New Age",
            "Oldies",
            "Other",
            "Pop",
            "R&B",
            "Rap",
            "Reggae",
            "Rock",
            "Techno",
            "Industrial",
            "Alternative",
            "Ska",
            "Death Metal",
            "Pranks",
            "Soundtrack",
            "Euro-Techno",
            "Ambient",
            "Trip-Hop",
            "Vocal",
            "Jazz+Funk",
            "Fusion",
            "Trance",
            "Classical",
            "Instrumental",
            "Acid",
            "House",
            "Game",
            "Sound Clip",
            "Gospel",
            "Noise",
            "AlternRock",
            "Bass",
            "Soul",
            "Punk",
            "Space",
            "Meditative",
            "Instrumental Pop",
            "Instrumental Rock",
            "Ethnic",
            "Gothic",
            "Darkwave",
            "Techno-Industrial",
            "Electronic",
            "Pop-Folk",
            "Eurodance",
            "Dream",
            "Southern Rock",
            "Comedy",
            "Cult",
            "Gangsta",
            "Top 40",
            "Christian Rap",
            "Pop/Funk",
            "Jungle",
            "Native American",
            "Cabaret",
            "New Wave",
            "Psychadelic",
            "Rave",
            "Showtunes",
            "Trailer",
            "Lo-Fi",
            "Tribal",
            "Acid Punk",
            "Acid Jazz",
            "Polka",
            "Retro",
            "Musical",
            "Rock & Roll",
            "Hard Rock",
            "Folk",
            "Folk-Rock",
            "National Folk",
            "Swing",
            "Fast Fusion",
            "Bebob",
            "Latin",
            "Revival",
            "Celtic",
            "Bluegrass",
            "Avantgarde",
            "Gothic Rock",
            "Progressive Rock",
            "Psychedelic Rock",
            "Symphonic Rock",
            "Slow Rock",
            "Big Band",
            "Chorus",
            "Easy Listening",
            "Acoustic",
            "Humour",
            "Speech",
            "Chanson",
            "Opera",
            "Chamber Music",
            "Sonata",
            "Symphony",
            "Booty Bass",
            "Primus",
            "Porn Groove",
            "Satire",
            "Slow Jam",
            "Club",
            "Tango",
            "Samba",
            "Folklore",
            "Ballad",
            "Power Ballad",
            "Rhythmic Soul",
            "Freestyle",
            "Duet",
            "Punk Rock",
            "Drum Solo",
            "Acapella",
            "Euro-House",
            "Dance Hall"
        );

        $filesize = filesize($mp3);
        $file     = fopen($mp3, "r");
        fseek($file, -128, SEEK_END);

        $tag = fread($file, 3);

        $data = array();
        if ($tag == "TAG") {
            $data["song"]    = trim(fread($file, 30));
            $data["artist"]  = trim(fread($file, 30));
            $data["album"]   = trim(fread($file, 30));
            $data["year"]    = trim(fread($file, 4));
            $data["comment"] = trim(fread($file, 30));
            $id              = ord(trim(fread($file, 1)));
            $data["genre"]   = '';
            if (isset($genre_arr[$id])) {
                $data["genre"] = $genre_arr[$id];
            }
        }
        fclose($file);

        return json_encode($data);
    }
    public function _convert_size($val)
    {
        $val  = trim($val);
        $last = strtolower($val[strlen($val) - 1]);
        settype($val, 'int');
        switch ($last) {
            case 'g':
                $val *= 1024 * 1024 * 1024;

            case 'm':
                $val *= 1024 * 1024;

            case 'k':
                 $val *= 1024;
        }

        return (int) @$val;
    }
}
