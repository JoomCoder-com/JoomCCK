<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

namespace JoomCoder\Component\Joomcck\Administrator\Extension;

use JoomCoder\Component\Joomcck\Administrator\Access\People;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Activity\Follows;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageForm;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageReader;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageStore;
use JoomCoder\Component\Joomcck\Administrator\Activity\Rounds;
use JoomCoder\Component\Joomcck\Administrator\Api\BlueprintActions;
use JoomCoder\Component\Joomcck\Administrator\Api\Kernel;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Files\FileStore;
use JoomCoder\Component\Joomcck\Administrator\Files\Pictures;
use JoomCoder\Component\Joomcck\Administrator\Files\RecordFiles;
use JoomCoder\Component\Joomcck\Administrator\Files\Uploader;
use JoomCoder\Component\Joomcck\Administrator\Filter\FilterChoice;
use JoomCoder\Component\Joomcck\Administrator\Filter\FilterLayouts;
use JoomCoder\Component\Joomcck\Administrator\Filter\Filters;
use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Layout\ScriptOverrides;
use JoomCoder\Component\Joomcck\Administrator\Migration\Migrator;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Record\AfterSaving;
use JoomCoder\Component\Joomcck\Administrator\Record\CategoryChoice;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFormBuilder;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentSaver;
use JoomCoder\Component\Joomcck\Administrator\Record\Drafts;
use JoomCoder\Component\Joomcck\Administrator\Record\FormChoice;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFormBuilder;
use JoomCoder\Component\Joomcck\Administrator\Record\Ratings;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordSaver;
use JoomCoder\Component\Joomcck\Administrator\Record\TagChoice;
use JoomCoder\Component\Joomcck\Administrator\Record\TagStore;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Language\Language;
use Joomla\CMS\User\User;
use Joomla\DI\Container;

\defined('_JEXEC') or die;

/**
 * The component, and the public PHP API of JoomCCK:
 * Factory::getApplication()->bootComponent('com_joomcck')->finder()->search(...)
 */
final class JoomcckComponent extends MVCComponent implements RouterServiceInterface
{
    use RouterServiceTrait;

    private Container $services;

    public function setServices(Container $services): void
    {
        $this->services = $services;
    }

    /**
     * All texts, whatever side of the website this is: the management app runs on both, and forms are the same
     * everywhere. An installed language pack goes before the English texts of the component, and what it does not say
     * is English.
     *
     * @param string[] $sides
     */
    public function loadTexts(Language $language, array $sides = [JPATH_SITE, JPATH_ADMINISTRATOR]): void
    {
        foreach ($sides as $side) {
            $language->load('com_joomcck', $side . '/components/com_joomcck');
            $language->load('com_joomcck', $side);
        }
    }

    public function follows(): Follows
    {
        return $this->services->get(Follows::class);
    }

    /** The messages people have. */
    public function messages(): MessageStore
    {
        return $this->services->get(MessageStore::class);
    }

    /** What Joomla's Scheduled Tasks do for JoomCCK. */
    public function rounds(): Rounds
    {
        return $this->services->get(Rounds::class);
    }

    public function messageReader(): MessageReader
    {
        return $this->services->get(MessageReader::class);
    }

    public function messageForm(): MessageForm
    {
        return $this->services->get(MessageForm::class);
    }

    public function people(): People
    {
        return $this->services->get(People::class);
    }

    public function policy(): Policy
    {
        return $this->services->get(Policy::class);
    }

    public function structure(): StructureRepository
    {
        return $this->services->get(StructureRepository::class);
    }

    public function fields(): FieldRegistry
    {
        return $this->services->get(FieldRegistry::class);
    }

    public function packages(): PackageRegistry
    {
        return $this->services->get(PackageRegistry::class);
    }

    public function finder(): RecordFinder
    {
        return $this->services->get(RecordFinder::class);
    }

    public function saver(): RecordSaver
    {
        return $this->services->get(RecordSaver::class);
    }

    public function drafts(): Drafts
    {
        return $this->services->get(Drafts::class);
    }

    public function afterSaving(): AfterSaving
    {
        return $this->services->get(AfterSaving::class);
    }

    public function files(): FileStore
    {
        return $this->services->get(FileStore::class);
    }

    public function pictures(): Pictures
    {
        return $this->services->get(Pictures::class);
    }

    public function recordFiles(): RecordFiles
    {
        return $this->services->get(RecordFiles::class);
    }

    public function uploader(): Uploader
    {
        return $this->services->get(Uploader::class);
    }

    public function categoryChoice(): CategoryChoice
    {
        return $this->services->get(CategoryChoice::class);
    }

    public function tagChoice(): TagChoice
    {
        return $this->services->get(TagChoice::class);
    }

    public function ratings(): Ratings
    {
        return $this->services->get(Ratings::class);
    }

    public function comments(): CommentFinder
    {
        return $this->services->get(CommentFinder::class);
    }

    public function commentSaver(): CommentSaver
    {
        return $this->services->get(CommentSaver::class);
    }

    public function commentForms(): CommentFormBuilder
    {
        return $this->services->get(CommentFormBuilder::class);
    }

    public function tags(): TagStore
    {
        return $this->services->get(TagStore::class);
    }

    public function recordForms(): RecordFormBuilder
    {
        return $this->services->get(RecordFormBuilder::class);
    }

    /** Which form of a content type somebody gets. */
    public function formChoice(): FormChoice
    {
        return $this->services->get(FormChoice::class);
    }

    /** What the lists of an App can be narrowed by. */
    public function filters(): Filters
    {
        return $this->services->get(Filters::class);
    }

    /** Which sets of filters somebody gets. */
    public function filterChoice(): FilterChoice
    {
        return $this->services->get(FilterChoice::class);
    }

    public function filterLayouts(): FilterLayouts
    {
        return $this->services->get(FilterLayouts::class);
    }

    public function layouts(): LayoutRenderer
    {
        return $this->services->get(LayoutRenderer::class);
    }

    /** Own scripts for the parts of a form. */
    public function scripts(): ScriptOverrides
    {
        return $this->services->get(ScriptOverrides::class);
    }

    public function themes(): ThemeRegistry
    {
        return $this->services->get(ThemeRegistry::class);
    }

    /** An App as data, the way app.json holds it: types, fields and settings, no records. */
    public function blueprint(int $appId): array
    {
        return (new BlueprintActions($this->services))->export(['id' => $appId], new User());
    }

    /** Takes over the data of JoomCCK 6. Asks for no permission: that is up to the caller. */
    public function migrator(): Migrator
    {
        return $this->services->get(Migrator::class);
    }

    public function api(): Kernel
    {
        return $this->services->get(Kernel::class);
    }
}
