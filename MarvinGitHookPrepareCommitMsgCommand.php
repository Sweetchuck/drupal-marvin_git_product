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
final class MarvinGitHookPrepareCommitMsgCommand extends GitHookCommandBase {

  public const string NAME = 'marvin:git-hook:prepare-commit-msg';

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    parent::configure();
    $this
      ->addArgument(
        'commitMsgFilePath',
        InputArgument::REQUIRED,
        'The name of the file that contains the commit log message.',
      )
      ->addArgument(
        'messageSource',
        InputArgument::OPTIONAL,
        'The source of the commit message. message|template|merge|squash|commit.',
      )
      ->addArgument(
        'sha1',
        InputArgument::OPTIONAL,
        'Documentation @todo',
      );
  }

}
