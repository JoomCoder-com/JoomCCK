# Hear what happens

For developers. JoomCCK tells plugins about everything that happens to a record or a comment: for points, a chat, another
program, statistics and so on. There is one event for all of it, `onJoomcckHappened`.

- It comes after the change is saved for good. Nothing can be stopped or changed here.
- It comes from everywhere: the website, the backend, scheduled tasks and other programs.
- A mistake in your plugin is written into Joomla's log. The person who saved something never sees it.
- The upgrade from version 6 tells nothing: what it copies is not new.

## A plugin that listens

Every plugin of the group `joomcck` or `system` can do it. This one writes a line for each new record and each comment.

```xml
<!-- plugins/joomcck/points/points.xml -->
<?xml version="1.0" encoding="UTF-8"?>
<extension type="plugin" group="joomcck" method="upgrade">
	<name>Points</name>
	<version>1.0.0</version>
	<namespace path="src">Acme\Plugin\Joomcck\Points</namespace>
	<files>
		<folder plugin="points">services</folder>
		<folder>src</folder>
	</files>
</extension>
```

```php
<?php
// plugins/joomcck/points/services/provider.php
defined('_JEXEC') or die;

use Acme\Plugin\Joomcck\Points\Extension\Points;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static fn () => new Points());
    }
};
```

```php
<?php
// plugins/joomcck/points/src/Extension/Points.php
namespace Acme\Plugin\Joomcck\Points\Extension;

use JoomCoder\Component\Joomcck\Administrator\Activity\HappenedEvent;
use JoomCoder\Component\Joomcck\Administrator\Activity\Happening;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;

defined('_JEXEC') or die;

final class Points extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [HappenedEvent::NAME => 'count'];
    }

    public function count(HappenedEvent $event): void
    {
        $points = match ($event->what) {
            Happening::RecordNew  => 10,
            Happening::CommentNew => 2,
            default               => 0,
        };

        // Guests have no account, and nobody did what time does.
        if ($points > 0 && ($event->by->id ?? 0) > 0) {
            Log::addLogger(['text_file' => 'points.php'], Log::INFO, ['points']);
            Log::add($event->by->username . ' +' . $points . ' ' . $event->record->title, Log::INFO, 'points');
        }
    }
}
```

## What is in it

| Name | What it is |
|---|---|
| `what` | What happened, see below |
| `app` | The App of the record |
| `record` | The record as it is stored now, with the answers of all fields |
| `comment` | The comment, or null. A deleted one is here as it was |
| `by` | Who did it. A guest has the id 0. Null when only time passed |
| `more` | `stars` of a rating (0.5 to 5), `vote` for a comment (1 or -1), `tags` (the ids of the new ones) |

**The record and the comment are complete**, also when they are not published, private, or hold answers only few people can
see. Ask before you show something of it to somebody: `$component->finder()->find($id, $user)` gives the record as this
person can see it, or null.

## What can happen

| Name | When |
|---|---|
| `record.new` | People can read it from now on. Told once, also when it is taken down and published again. A planned record is new when its time comes |
| `record.waits` | It waits for approval, as a new one or after a change |
| `record.approved` | Somebody published it |
| `record.changed` | Answers were changed |
| `record.unpublished`, `record.archived`, `record.deleted` | Its state was changed. Deleted means that it is in the trash |
| `record.featured`, `record.featured_over` | It is featured, or the time for that is over |
| `record.ended` | The time it was published for is over |
| `record.tagged` | It got new tags on its page |
| `record.rated` | Somebody gave it stars |
| `comment.new` | People can read it from now on. Told once |
| `comment.answered` | The new comment answers another one. Comes together with `comment.new` |
| `comment.waits` | It waits for approval |
| `comment.approved`, `comment.unpublished`, `comment.deleted` | Somebody did that, or too many bad ratings |
| `comment.changed` | Its text was changed |
| `comment.rated` | Somebody said that it is good or bad |

What comes with time (`record.ended`, `record.featured_over`, and `record.new` of a planned record) is told by the scheduled
task "JoomCCK: messages and dates".
