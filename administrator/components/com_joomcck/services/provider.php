<?php

/**
 * @package    JoomCCK
 * @copyright  (C) 2012 JoomCoder <https://www.joomcoder.com>
 * @license    GNU General Public License version 2 or later
 */

\defined('_JEXEC') or die;

use JoomCoder\Component\Joomcck\Administrator\Access\People;
use JoomCoder\Component\Joomcck\Administrator\Access\Policy;
use JoomCoder\Component\Joomcck\Administrator\Activity\Announcer;
use JoomCoder\Component\Joomcck\Administrator\Activity\DueRecords;
use JoomCoder\Component\Joomcck\Administrator\Activity\Follows;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageForm;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageMailer;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageReader;
use JoomCoder\Component\Joomcck\Administrator\Activity\MessageStore;
use JoomCoder\Component\Joomcck\Administrator\Activity\Messenger;
use JoomCoder\Component\Joomcck\Administrator\Activity\Rounds;
use JoomCoder\Component\Joomcck\Administrator\Api\Kernel;
use JoomCoder\Component\Joomcck\Administrator\Extension\JoomcckComponent;
use JoomCoder\Component\Joomcck\Administrator\Extension\OtherLanguage;
use JoomCoder\Component\Joomcck\Administrator\Fields\FieldRegistry;
use JoomCoder\Component\Joomcck\Administrator\Files\CommentFiles;
use JoomCoder\Component\Joomcck\Administrator\Files\FileStore;
use JoomCoder\Component\Joomcck\Administrator\Files\Pictures;
use JoomCoder\Component\Joomcck\Administrator\Files\RecordFiles;
use JoomCoder\Component\Joomcck\Administrator\Files\Uploader;
use JoomCoder\Component\Joomcck\Administrator\Filter\FilterChoice;
use JoomCoder\Component\Joomcck\Administrator\Filter\FilterLayouts;
use JoomCoder\Component\Joomcck\Administrator\Filter\Filters;
use JoomCoder\Component\Joomcck\Administrator\Form\BlockKinds;
use JoomCoder\Component\Joomcck\Administrator\Form\FormLayout;
use JoomCoder\Component\Joomcck\Administrator\Layout\LayoutRenderer;
use JoomCoder\Component\Joomcck\Administrator\Layout\ScriptOverrides;
use JoomCoder\Component\Joomcck\Administrator\Migration\Migrator;
use JoomCoder\Component\Joomcck\Administrator\Packages\PackageRegistry;
use JoomCoder\Component\Joomcck\Administrator\Record\AfterSaving;
use JoomCoder\Component\Joomcck\Administrator\Record\AnswerTexts;
use JoomCoder\Component\Joomcck\Administrator\Record\CategoryChoice;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentFormBuilder;
use JoomCoder\Component\Joomcck\Administrator\Record\CommentSaver;
use JoomCoder\Component\Joomcck\Administrator\Record\Drafts;
use JoomCoder\Component\Joomcck\Administrator\Record\FormChoice;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordDetails;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFinder;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordFormBuilder;
use JoomCoder\Component\Joomcck\Administrator\Record\Ratings;
use JoomCoder\Component\Joomcck\Administrator\Record\RecordSaver;
use JoomCoder\Component\Joomcck\Administrator\Record\TagChoice;
use JoomCoder\Component\Joomcck\Administrator\Record\TagStore;
use JoomCoder\Component\Joomcck\Administrator\Record\TitleRules;
use JoomCoder\Component\Joomcck\Administrator\Settings\AppSettings;
use JoomCoder\Component\Joomcck\Administrator\Settings\CategorySettings;
use JoomCoder\Component\Joomcck\Administrator\Settings\Choices;
use JoomCoder\Component\Joomcck\Administrator\Settings\FieldSettings;
use JoomCoder\Component\Joomcck\Administrator\Settings\FilterSettings;
use JoomCoder\Component\Joomcck\Administrator\Settings\FormSettings;
use JoomCoder\Component\Joomcck\Administrator\Settings\TypeSettings;
use JoomCoder\Component\Joomcck\Administrator\Structure\StructureRepository;
use JoomCoder\Component\Joomcck\Administrator\Theme\ThemeRegistry;
use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\DispatcherInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\JoomCoder\\Component\\Joomcck'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\JoomCoder\\Component\\Joomcck'));
        $container->registerServiceProvider(new RouterFactory('\\JoomCoder\\Component\\Joomcck'));

        $container->share(
            Announcer::class,
            static fn (Container $c) => new Announcer(
                $c->get(DispatcherInterface::class),
                $c->get(StructureRepository::class),
                $c->get(RecordFinder::class),
                $c->get(CommentFinder::class),
                $c->get(Messenger::class)
            )
        );
        $container->share(MessageStore::class, static fn (Container $c) => new MessageStore($c->get(DatabaseInterface::class)));
        $container->share(
            Messenger::class,
            static fn (Container $c) => new Messenger(
                $c->get(DatabaseInterface::class),
                $c->get(Policy::class),
                $c->get(RecordFinder::class),
                $c->get(CommentFinder::class),
                $c->get(Follows::class),
                $c->get(MessageStore::class),
                $c->get(UserFactoryInterface::class)
            )
        );
        $container->share(
            MessageReader::class,
            static fn (Container $c) => new MessageReader(
                $c->get(StructureRepository::class),
                $c->get(RecordFinder::class),
                $c->get(CommentFinder::class),
                $c->get(AnswerTexts::class),
                $c->get(People::class)
            )
        );
        $container->share(
            MessageForm::class,
            static fn (Container $c) => new MessageForm($c->get(StructureRepository::class), $c->get(Policy::class), $c->get(MessageStore::class))
        );
        $container->share(OtherLanguage::class, static fn (Container $c) => new OtherLanguage($c->get(LanguageFactoryInterface::class)));
        $container->share(
            Rounds::class,
            static fn (Container $c) => new Rounds(
                $c->get(DatabaseInterface::class),
                new DueRecords($c->get(DatabaseInterface::class), $c->get(Announcer::class)),
                new MessageMailer(
                    $c->get(DatabaseInterface::class),
                    $c->get(MessageStore::class),
                    $c->get(MessageReader::class),
                    $c->get(UserFactoryInterface::class),
                    $c->get(MailerFactoryInterface::class),
                    $c->get(LanguageFactoryInterface::class),
                    $c->get(OtherLanguage::class)
                ),
                $c->get(MessageStore::class)
            )
        );
        $container->share(AnswerTexts::class, static fn (Container $c) => new AnswerTexts($c->get(FieldRegistry::class), $c->get(Policy::class)));
        $container->share(
            Follows::class,
            static fn (Container $c) => new Follows($c->get(DatabaseInterface::class), $c->get(Policy::class), $c->get(StructureRepository::class))
        );
        $container->share(Policy::class, static fn (Container $c) => new Policy($c->get(StructureRepository::class)));
        $container->share(
            FieldRegistry::class,
            static fn (Container $c) => new FieldRegistry($c->get(DispatcherInterface::class))
        );
        $container->share(
            PackageRegistry::class,
            static fn (Container $c) => new PackageRegistry($c->get(DispatcherInterface::class))
        );
        $container->share(
            StructureRepository::class,
            static fn (Container $c) => new StructureRepository($c->get(DatabaseInterface::class))
        );
        $container->share(
            LayoutRenderer::class,
            static fn (Container $c) => new LayoutRenderer($c->get(FieldRegistry::class), $c->get(PackageRegistry::class))
        );
        $container->share(ThemeRegistry::class, static fn (Container $c) => new ThemeRegistry($c->get(PackageRegistry::class), $c->get(DatabaseInterface::class)));
        $container->share(
            ScriptOverrides::class,
            static fn (Container $c) => new ScriptOverrides($c->get(LayoutRenderer::class), $c->get(ThemeRegistry::class), $c->get(BlockKinds::class))
        );
        $container->share(
            RecordFinder::class,
            static fn (Container $c) => new RecordFinder(
                $c->get(DatabaseInterface::class),
                $c->get(StructureRepository::class),
                $c->get(FieldRegistry::class),
                $c->get(Policy::class),
                $c->get(CommentFinder::class)
            )
        );
        $container->share(
            CategoryChoice::class,
            static fn (Container $c) => new CategoryChoice(
                $c->get(DatabaseInterface::class),
                $c->get(StructureRepository::class),
                $c->get(Policy::class)
            )
        );

        $container->share(
            Ratings::class,
            static fn (Container $c) => new Ratings($c->get(DatabaseInterface::class), $c->get(Policy::class), $c->get(StructureRepository::class), $c->get(Announcer::class))
        );
        $container->share(
            CommentFinder::class,
            static fn (Container $c) => new CommentFinder(
                $c->get(DatabaseInterface::class),
                $c->get(Policy::class),
                $c->get(StructureRepository::class),
                $c->get(FileStore::class)
            )
        );
        $container->share(
            CommentFormBuilder::class,
            static fn (Container $c) => new CommentFormBuilder($c->get(Policy::class), $c->get(StructureRepository::class), $c->get(Follows::class))
        );
        $container->share(
            CommentSaver::class,
            static fn (Container $c) => new CommentSaver(
                $c->get(DatabaseInterface::class),
                $c->get(Policy::class),
                $c->get(StructureRepository::class),
                $c->get(CommentFormBuilder::class),
                new CommentFiles($c->get(FileStore::class), $c->get(RecordFiles::class)),
                $c->get(CommentFinder::class),
                $c->get(Follows::class),
                $c->get(Announcer::class)
            )
        );
        $container->share(TagStore::class, static fn (Container $c) => new TagStore($c->get(DatabaseInterface::class)));
        $container->share(
            TagChoice::class,
            static fn (Container $c) => new TagChoice($c->get(TagStore::class), $c->get(RecordFinder::class), $c->get(Policy::class))
        );
        $container->share(People::class, static fn (Container $c) => new People($c->get(DatabaseInterface::class)));
        $container->share(RecordDetails::class, static fn (Container $c) => new RecordDetails($c->get(Policy::class), $c->get(People::class)));
        $container->share(
            RecordFormBuilder::class,
            static fn (Container $c) => new RecordFormBuilder(
                $c->get(StructureRepository::class),
                $c->get(FieldRegistry::class),
                $c->get(Policy::class),
                $c->get(CategoryChoice::class),
                $c->get(TagChoice::class),
                $c->get(FormLayout::class),
                $c->get(RecordFinder::class),
                $c->get(RecordDetails::class)
            )
        );
        $container->share(BlockKinds::class, static fn (Container $c) => new BlockKinds($c->get(DispatcherInterface::class)));
        $container->share(FormLayout::class, static fn (Container $c) => new FormLayout($c->get(BlockKinds::class)));
        $container->share(
            Filters::class,
            static fn (Container $c) => new Filters(
                $c->get(StructureRepository::class),
                $c->get(FieldRegistry::class),
                $c->get(Policy::class),
                $c->get(RecordFinder::class)
            )
        );
        $container->share(FilterLayouts::class, static fn (Container $c) => new FilterLayouts($c->get(BlockKinds::class), $c->get(LayoutRenderer::class)));
        $container->share(FilterChoice::class, static fn (Container $c) => new FilterChoice($c->get(StructureRepository::class)));
        $container->share(FilterSettings::class, static fn (Container $c) => new FilterSettings($c->get(Choices::class)));
        $container->share(FormChoice::class, static fn (Container $c) => new FormChoice($c->get(StructureRepository::class)));
        $container->share(
            Choices::class,
            static fn (Container $c) => new Choices($c->get(DatabaseInterface::class), $c->get(StructureRepository::class), $c->get(LayoutRenderer::class))
        );
        $container->share(
            AppSettings::class,
            static fn (Container $c) => new AppSettings($c->get(Choices::class), $c->get(LayoutRenderer::class), $c->get(ThemeRegistry::class), $c->get(Rounds::class))
        );
        $container->share(
            TypeSettings::class,
            static fn (Container $c) => new TypeSettings($c->get(StructureRepository::class), $c->get(Choices::class))
        );
        $container->share(FieldSettings::class, static fn (Container $c) => new FieldSettings($c->get(Choices::class)));
        $container->share(FormSettings::class, static fn (Container $c) => new FormSettings($c->get(StructureRepository::class), $c->get(Choices::class)));
        $container->share(CategorySettings::class, static fn (Container $c) => new CategorySettings($c->get(StructureRepository::class), $c->get(Choices::class)));
        $container->share(FileStore::class, static fn (Container $c) => new FileStore($c->get(DatabaseInterface::class)));
        $container->share(Pictures::class, static fn (Container $c) => new Pictures($c->get(FileStore::class)));
        $container->share(
            Uploader::class,
            static fn (Container $c) => new Uploader($c->get(FileStore::class), $c->get(Pictures::class))
        );
        $container->share(
            RecordFiles::class,
            static fn (Container $c) => new RecordFiles(
                $c->get(FileStore::class),
                $c->get(Pictures::class),
                $c->get(RecordFinder::class),
                $c->get(Policy::class)
            )
        );
        $container->share(
            RecordSaver::class,
            static fn (Container $c) => new RecordSaver(
                $c->get(DatabaseInterface::class),
                $c->get(MVCFactoryInterface::class),
                $c->get(StructureRepository::class),
                $c->get(FieldRegistry::class),
                $c->get(RecordFormBuilder::class),
                $c->get(FormChoice::class),
                $c->get(CategoryChoice::class),
                $c->get(TagChoice::class),
                $c->get(TagStore::class),
                $c->get(RecordFiles::class),
                $c->get(Policy::class),
                $c->get(RecordDetails::class),
                new TitleRules($c->get(DatabaseInterface::class)),
                $c->get(Announcer::class)
            )
        );
        $container->share(
            Drafts::class,
            static fn (Container $c) => new Drafts($c->get(DatabaseInterface::class), $c->get(FileStore::class))
        );
        $container->share(
            AfterSaving::class,
            static fn (Container $c) => new AfterSaving(
                $c->get(StructureRepository::class),
                $c->get(AnswerTexts::class),
                $c->get(MailerFactoryInterface::class)
            )
        );
        $container->share(
            Migrator::class,
            static fn (Container $c) => new Migrator(
                $c->get(DatabaseInterface::class),
                $c->get(StructureRepository::class),
                $c->get(FieldRegistry::class),
                $c->get(MVCFactoryInterface::class),
                $c->get(FileStore::class),
                $c->get(Pictures::class)
            )
        );
        $container->share(Kernel::class, static fn (Container $c) => new Kernel($c, $c->get(Policy::class)));

        $container->set(
            ComponentInterface::class,
            static function (Container $c) {
                $component = new JoomcckComponent($c->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($c->get(MVCFactoryInterface::class));
                $component->setRouterFactory($c->get(RouterFactoryInterface::class));
                $component->setServices($c);

                return $component;
            }
        );
    }
};
