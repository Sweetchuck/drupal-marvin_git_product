<?php

declare(strict_types=1);

namespace Drush\Commands\marvin_git_product;

use Drupal\marvin\ContainerInitializer;
use Drupal\marvin\Utils;
use Drupal\marvin_git\GitHook\CommandEvent as GitHookCommandEvent;
use Drupal\marvin_git\Robo\GitCommitMsgValidatorTaskLoader;
use Drush\Commands\AutowireTrait;
use Drush\Config\DrushConfig;
use League\Container\ContainerAwareInterface;
use League\Container\ContainerAwareTrait;
use League\Container\DefinitionContainerInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Robo\Collection\CollectionBuilder;
use Robo\Contract\BuilderAwareInterface;
use Robo\TaskAccessor;
use Sweetchuck\Robo\Git\GitTaskLoader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Filesystem\Path;

#[AsCommand(
  name: self::NAME,
  description: 'This is just an event subscriber.',
  hidden: TRUE,
)]
final class MarvinSubscriberGitHookCommand extends Command implements BuilderAwareInterface, ContainerAwareInterface {

  use ContainerAwareTrait;
  use AutowireTrait {
    create as protected autowireCreate;
  }
  use TaskAccessor;
  use GitTaskLoader;
  use GitCommitMsgValidatorTaskLoader;

  public const string NAME = 'marvin-git-product:subscriber:git-hook';

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    ContainerInitializer::initialize($container);

    return self::autowireCreate($container);
  }

  public function __construct(
    #[Autowire('config')]
    protected DrushConfig $drushConfig,
    #[Autowire(Utils::class)]
    protected Utils $utils,
    #[Autowire('logger')]
    protected LoggerInterface $logger,
    #[Autowire('eventDispatcher')]
    protected EventDispatcherInterface $eventDispatcher,
    #[Autowire('container')]
    DefinitionContainerInterface $container,
  ) {
    $this->setContainer($container);
    parent::__construct();

    $this->eventDispatcher->addListener(
      GitHookCommandEvent::EVENT_COMMIT_MSG_TASKS_COLLECT,
      $this->onEventCommitMsgTasksCollect(...),
    );

    $this->eventDispatcher->addListener(
      GitHookCommandEvent::EVENT_POST_CHECKOUT_TASKS_COLLECT,
      $this->onEventPostCheckoutTasksCollect(...),
    );
  }

  public function onEventCommitMsgTasksCollect(GitHookCommandEvent $event): void {
    $commitMsgFileName = $event->input->getArgument('commitMsgFileName');
    if (!file_exists($commitMsgFileName)) {
      $commitMsgFileName = Path::join(
        $this->utils->getProjectRootDir($this->drushConfig),
        $commitMsgFileName,
      );
    }

    // @todo A task with very low weight should read the file content and store it in the state.
    $event->taskDefinitions['Test-GitCommitMsg.marvin_git_product'] = [
      'provider' => 'marvin_git_product',
      'weight' => 0,
      'task' => $this->getTaskGitCommitMsgValidator($commitMsgFileName, $this->getRules()),
    ];
  }

  public function onEventPostCheckoutTasksCollect(GitHookCommandEvent $event): void {
    $event->taskDefinitions['Add-ChangedFiles.marvin_git_product'] = [
      'weight' => -900,
      'provider' => 'marvin_git_product',
      'description' => 'Adds "changed.files" to the state.',
      'task' => $this
        ->taskGitListChangedFiles()
        ->setWorkingDirectory('.')
        ->setFromRevName($event->input->getArgument('refPrevious'))
        ->setToRevName($event->input->getArgument('refHead'))
        ->setAssetNamePrefix('changed.'),
    ];
  }

  /**
   * @return \Robo\Collection\CollectionBuilder|\Drupal\marvin_git\Robo\Task\GitCommitMsgValidatorTask
   */
  protected function getTaskGitCommitMsgValidator(string $commitMsgFileName, array $rules): CollectionBuilder {
    return $this
      ->taskMarvinGitCommitMsgValidator()
      ->setFileName($commitMsgFileName)
      ->setRules($rules);
  }

  protected function getRules(): array {
    return $this
      ->drushConfig
      ->get('marvin_git.hook.commit-msg.settings.rules', []);
  }

}
