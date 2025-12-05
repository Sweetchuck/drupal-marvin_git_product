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
final class MarvinGitHookPreRebaseCommand extends GitHookCommandBase {

  public const string NAME = 'marvin:git-hook:pre-rebase';

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    parent::configure();
    $this
      ->addArgument(
        'upstream',
        InputArgument::REQUIRED,
        'the upstream from which the series was forked.',
      )
      ->addArgument(
        'branch',
        InputArgument::OPTIONAL,
        'The branch being rebased, and is not set when rebasing the current branch.',
      );
  }

}
