<?php

declare(strict_types=1);

namespace Drupal\marvin_git_product;

use Drupal\marvin\ContainerInitializer;
use Drupal\marvin\MarvinTaskDefinitionCommandTrait;
use Drupal\marvin\Utils;
use Drupal\marvin_git\GitHook\CommandEvent as GitHookCommandEvent;
use Drupal\marvin_git\GitHookCommandTrait;
use Drush\Commands\AutowireTrait;
use Drush\Config\DrushConfig;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Robo\Contract\BuilderAwareInterface;
use Robo\TaskAccessor;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

abstract class GitHookCommandBase extends Command implements BuilderAwareInterface {

  use AutowireTrait {
    create as protected autowireCreate;
  }
  use TaskAccessor;
  use GitHookCommandTrait;
  use MarvinTaskDefinitionCommandTrait;

  /**
   * @override
   */
  public const string NAME = 'marvin:git-hook:override-me';

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    ContainerInitializer::initialize($container);

    return static::autowireCreate($container);
  }

  public function __construct(
    #[Autowire('eventDispatcher')]
    protected EventDispatcherInterface $eventDispatcher,
    #[Autowire('config')]
    protected DrushConfig $drushConfig,
    #[Autowire(Utils::class)]
    protected Utils $utils,
    #[Autowire('logger')]
    protected LoggerInterface $logger,
  ) {
    parent::__construct();

    $this->eventDispatcher->addListener(
      GitHookCommandEvent::EVENT_ALL_TASKS_COLLECT,
      $this->onEventMarvinGitHookAllTasksCollect(...),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function execute(InputInterface $input, OutputInterface $output): int {
    $gitHookName = $this->getGitHookName();

    $event = $this->eventDispatcher->dispatch(
      new GitHookCommandEvent(
        $input,
        $output,
        $gitHookName,
        $this->collectionBuilder(),
        [],
      ),
      GitHookCommandEvent::getGitHookEventName($gitHookName, 'tasks.collect')
    );
    $event = $this->eventDispatcher->dispatch(
      new GitHookCommandEvent(
        $input,
        $output,
        $gitHookName,
        $event->collectionBuilder,
        $event->taskDefinitions,
      ),
      GitHookCommandEvent::EVENT_ALL_TASKS_COLLECT,
    );

    $event = $this->eventDispatcher->dispatch(
      new GitHookCommandEvent(
        $input,
        $output,
        $gitHookName,
        $event->collectionBuilder,
        $event->taskDefinitions,
      ),
      GitHookCommandEvent::EVENT_ALL_TASKS_ALTER
    );
    $event = $this->eventDispatcher->dispatch(
      new GitHookCommandEvent(
        $input,
        $output,
        $gitHookName,
        $event->collectionBuilder,
        $event->taskDefinitions,
      ),
      GitHookCommandEvent::getGitHookEventName($gitHookName, 'tasks.alter'),
    );

    return $this->mtdRun(
      static::NAME,
      $event->collectionBuilder,
      $event->taskDefinitions,
    );
  }

  public function onEventMarvinGitHookAllTasksCollect(GitHookCommandEvent $event): void {
    $event->taskDefinitions += $this->getTaskDefsGitHookAllInitStateDateBase($event);
  }

  protected function getGitHookName(): string {
    $parts = explode(':', static::NAME);

    return $parts[2];
  }

}
