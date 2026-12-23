<?php
/**
 * Joomcck by joomcoder
 * a component for Joomla! 1.7 - 2.5 CMS (http://www.joomla.org)
 * Author Website: https://www.joomcoder.com/
 *
 * @copyright Copyright (C) 2012 joomcoder (https://www.joomcoder.com). All rights reserved.
 * @license   GNU/GPL http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die();

require_once JPATH_ROOT . '/components/com_joomcck/library/php/fields/joomcckupload.php';

class JFormFieldCAudio extends CFormFieldUpload
{

	/**
	 * Methods the public field dispatchers may call on this field (see
	 * CFormField::dispatchWhitelist(); everything else is denied).
	 */
	protected function dispatchWhitelist()
	{
		return array_merge_recursive(parent::dispatchWhitelist(), array(
			'ajax' => array('onConvert')
		));
	}



	public $tracks;
	public $el;



	public function getInput()
	{
		$js = "function afterupload(w, s){
			$$('#'+s.id+' div.result').set('html', '" . addslashes(\Joomla\CMS\Language\Text::_('P_CONVERTING')) . "').setStyle('background', 'url(\"" . \Joomla\CMS\Uri\Uri::root(TRUE) . "/media/com_joomcck/js/mooupload/imgs/load_bg_green.gif\")');
			new Request.JSON({
				url: Joomcck.field_call_url,
	    		method:'post',
	    		async: 'false',
	    		data:{
	    			field_id: {$this->id},
					func:'onConvert',
					field:'audio',
					record_id: 0,
					file:s
				},
				onComplete: function(json) {
	    			if(!json)
	    			{
	    				return;
	    			}
	    			if(!json.success)
	    			{
	    				alert(json.error);
	    				return;
	    			}
	    			$$('#'+s.id+' div.result').set('html', '" . addslashes(\Joomla\CMS\Language\Text::_('P_FINISHED')) . "').setStyle('background', 'none');
	    		}
			}).send();
		}";

		\Joomla\CMS\Factory::getDocument()->addScriptDeclaration($js);

		$params['width']  = $this->params->get('params.width', 0);
		$params['height'] = $this->params->get('params.height', 0);

		$params['max_size']         = ($this->params->get('params.max_size', 10000) * 1024);
		$params['method']           = $this->params->get('params.method', 'auto');
		$params['max_count']        = $this->params->get('params.max_count', 0);
		$params['file_formats']     = $this->params->get('params.file_formats', 'mp3, ogg, wav');
		$params['allow_edit_title'] = $this->params->get('params.allow_edit_title', 1);
		$params['allow_add_descr']  = $this->params->get('params.allow_add_descr', 1);

		if($this->params->get('params.convert'))
		{
			$params['callback'] = 'afterupload';
		}
		$this->options = $params;
		$this->upload  = parent::getInput();

		return $this->_display_input();
	}

	/**
	 * Convert a just-uploaded audio file to the other format (ffmpeg).
	 * Hardened: the file name from the request is only used to look the file up in
	 * #__js_res_files; it must belong to this field and be the current user's own
	 * unsaved upload, and the path handed to the shell comes from the database row,
	 * with every argument escaped. Before, the request's upload_name was put into
	 * the proc_open() command line as is (unauthenticated command injection).
	 */
	public function onConvert($params)
	{
		$user = \Joomla\CMS\Factory::getApplication()->getIdentity();

		if(!$this->params->get('params.convert') || !$user->get('id'))
		{
			$this->setError(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'));

			return 0;
		}

		$name = isset($params['file']['upload_name']) ? (string) $params['file']['upload_name'] : '';
		$name = basename($name);

		if($name === '')
		{
			return 0;
		}

		$db    = \Joomla\CMS\Factory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('fullpath'))
			->from($db->quoteName('#__js_res_files'))
			->where($db->quoteName('filename') . ' = ' . $db->quote($name))
			->where($db->quoteName('field_id') . ' = ' . (int) $this->id)
			->where($db->quoteName('user_id') . ' = ' . (int) $user->get('id'))
			->where($db->quoteName('saved') . ' = 0');
		$fullpath = (string) $db->setQuery($query, 0, 1)->loadResult();

		if($fullpath === '')
		{
			$this->setError(\Joomla\CMS\Language\Text::_('JERROR_ALERTNOAUTHOR'));

			return 0;
		}

		$com_params = \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck');
		$root       = \Joomla\Filesystem\Path::clean(JPATH_ROOT . DIRECTORY_SEPARATOR . $com_params->get('general_upload'));
		$from       = \Joomla\Filesystem\Path::clean(JPATH_ROOT . DIRECTORY_SEPARATOR . $fullpath);

		if(!JoomcckUploads::isPlainPath($fullpath) || strpos($from, $root . DIRECTORY_SEPARATOR) !== 0 || !is_file($from))
		{
			return 0;
		}

		switch(strtolower(pathinfo($from, PATHINFO_EXTENSION)))
		{
			case 'mp3':
				$this->_convert($from, array('-acodec', 'libvorbis'), 'ogg');
				break;
			case 'ogg':
			case 'wav':
				$this->_convert($from, array('-acodec', 'libmp3lame'), 'mp3');
				break;
		}

		return 1;
	}

	private function _convert($src, array $codec, $ext)
	{
		$descriptorspec = array(0 => array("file", JPATH_ROOT . '/logs/convertion_in.txt', "a"), 1 => array("file", JPATH_ROOT . '/logs/convertion_out.txt', "a"), 2 => array("file", JPATH_ROOT . '/logs/convertion_err.txt', "a"));

		$dest    = substr($src, 0, -strlen(pathinfo($src, PATHINFO_EXTENSION))) . $ext;
		$command = escapeshellcmd((string) $this->params->get('params.command', 'ffmpeg'))
			. ' -i ' . escapeshellarg($src)
			. ' ' . implode(' ', array_map('escapeshellarg', $codec))
			. ' ' . escapeshellarg($dest);

		$p = proc_open($command, $descriptorspec, $pipes, \Joomla\Filesystem\Path::clean(JPATH_ROOT . DIRECTORY_SEPARATOR . \Joomla\CMS\Component\ComponentHelper::getParams('com_joomcck')->get('general_upload')));
		if(is_resource($p))
		{
			proc_close($p);
		}
	}

	/**
	 * MIME type for an audio file, by extension.
	 */
	public static function audioMime($filename)
	{
		$map = [
			'mp3'  => 'audio/mpeg',
			'wav'  => 'audio/wav',
			'ogg'  => 'audio/ogg',
			'oga'  => 'audio/ogg',
			'opus' => 'audio/ogg',
			'm4a'  => 'audio/mp4',
			'aac'  => 'audio/mp4',
			'mp4'  => 'audio/mp4',
			'flac' => 'audio/flac',
			'webm' => 'audio/webm',
		];

		$ext = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));

		return $map[$ext] ?? 'audio/mpeg';
	}

	/**
	 * Render a MediaElement.js audio player for the field's tracks.
	 * Exposes window.JcckAudio[<playerId>] with play(index) / stop() for external track buttons.
	 *
	 * @param   object  $record    Record
	 * @param   string  $client    tmpl_full | tmpl_list
	 * @param   bool    $listbar   Render a clickable track list under the player
	 *
	 * @return string
	 */
	public function renderPlayer($record, $client = 'tmpl_full', $listbar = false)
	{
		$playerId = 'jcck-audio-' . (int) $this->id . '-' . (int) $record->id;
		$tracks   = [];

		foreach ($this->tracks as $file)
		{
			$tracks[] = [
				'src'   => $this->getFileUrl($file),
				'type'  => self::audioMime($file->fullpath ?: $file->filename),
				'title' => $file->title ?: $file->realname,
			];
		}

		if (!$tracks)
		{
			return '';
		}

		$width = trim((string) $this->params->get($client . '.width', ''));
		$style = $width !== '' ? 'max-width:' . (int) $width . 'px;' : '';

		ob_start();
		?>
		<div class="jcck-audio-player mb-3" style="<?php echo $style; ?>">
			<audio id="<?php echo $playerId; ?>" preload="metadata" controls style="width:100%">
				<source src="<?php echo htmlspecialchars($tracks[0]['src'], ENT_QUOTES, 'UTF-8'); ?>"
						type="<?php echo $tracks[0]['type']; ?>">
			</audio>
			<?php if ($listbar && count($tracks) > 1): ?>
				<ol class="list-group list-group-numbered mt-2" id="<?php echo $playerId; ?>-list">
					<?php foreach ($tracks as $i => $track): ?>
						<li class="list-group-item list-group-item-action<?php echo $i === 0 ? ' active' : ''; ?>"
							role="button" data-index="<?php echo $i; ?>">
							<?php echo htmlspecialchars($track['title'], ENT_QUOTES, 'UTF-8'); ?>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
		<script>
			(function () {
				var id = <?php echo json_encode($playerId); ?>,
					tracks = <?php echo json_encode($tracks, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
					current = 0;

				window.JcckAudio = window.JcckAudio || {};

				function init() {
					var el = document.getElementById(id);
					if (!el || typeof MediaElementPlayer === 'undefined') return;

					var list = document.getElementById(id + '-list');
					var api = window.JcckAudio[id] = {
						player: null,
						media: null,
						tracks: tracks,
						current: function () { return current; },
						load: function (i) {
							if (!tracks[i]) return;
							current = i;
							api.player.setSrc([{src: tracks[i].src, type: tracks[i].type}]);
							api.player.load();
							if (list) {
								list.querySelectorAll('[data-index]').forEach(function (li) {
									li.classList.toggle('active', +li.dataset.index === i);
								});
							}
						},
						play: function (i) {
							if (typeof i === 'number' && i !== current) api.load(i);
							api.player.play();
						},
						stop: function () {
							api.player.pause();
							try { api.player.setCurrentTime(0); } catch (e) {}
						}
					};

					api.player = new MediaElementPlayer(el, {
						features: ['playpause', 'current', 'progress', 'duration', 'volume'],
						audioWidth: '100%',
						stretching: 'responsive',
						success: function (media) {
							api.media = media;
							media.dispatchEvent(new CustomEvent('jcck:ready'));
							document.dispatchEvent(new CustomEvent('jcck:audio-ready', {detail: id}));
							media.addEventListener('ended', function () {
								if (current + 1 < tracks.length) api.play(current + 1);
							});
						}
					});

					if (list) {
						list.addEventListener('click', function (e) {
							var li = e.target.closest('[data-index]');
							if (li) api.play(+li.dataset.index);
						});
					}
				}

				if (document.readyState === 'loading') {
					document.addEventListener('DOMContentLoaded', init);
				} else {
					init();
				}
			})();
		</script>
		<?php

		return ob_get_clean();
	}

	public function onRenderFull($record, $type, $section)
	{
		return $this->_render('full', $record, $type, $section);
	}

	public function onRenderList($record, $type, $section)
	{
		return $this->_render('list', $record, $type, $section);
	}

	private function _render($client, $record, $type, $section)
	{
		$doc = \Joomla\CMS\Factory::getDocument();
		$doc->addStyleSheet(\Joomla\CMS\Uri\Uri::root(TRUE) . '/media/com_joomcck/css/mediaelement/mediaelementplayer.min.css');
		$doc->addScript(\Joomla\CMS\Uri\Uri::root(TRUE) . '/media/com_joomcck/js/mediaelement/mediaelement-and-player.min.js');

		$browser             = \Joomla\CMS\Environment\Browser::getInstance();
		$this->user          = \Joomla\CMS\Factory::getApplication()->getIdentity();
		$this->descr         = $this->params->get('params.allow_add_descr', 0);
		$this->download_type = '[{type: "download"}]';

		if($this->params->get('params.convert'))
		{
			$this->download_type = '[{type: "html5"}]';
		}

		$this->tracks = $this->getFiles($record, TRUE);
		$this->el     = array();
		$r            = 0;

		if(count($this->tracks) <= 0)
			return;

		return $this->_display_output($client, $record, $type, $section);
	}
}
