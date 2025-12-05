<?php

declare(strict_types=1);

namespace Drush\Commands\marvin_git_product;

use Drupal\marvin_git_product\GitHookCommandBase;
use Drush\Attributes\Bootstrap as CliBootstrap;
use Drush\Boot\DrupalBootLevels;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;

#[AsCommand(
  name: self::NAME,
  description: 'Automatically called by git-hook scripts.',
  hidden: TRUE,
)]
#[CliBootstrap(level: DrupalBootLevels::NONE)]
final class MarvinGitHookPushToCheckoutCommand extends GitHookCommandBase {

  public const string NAME = 'marvin:git-hook:push-to-checkout';

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    parent::configure();
    $this
      ->addArgument(
        'newCommit',
        InputArgument::REQUIRED,
        'The commit with which the tip of the current branch is going to be updated.',
      );
  }

}
