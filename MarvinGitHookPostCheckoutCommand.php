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
final class MarvinGitHookPostCheckoutCommand extends GitHookCommandBase {

  public const string NAME = 'marvin:git-hook:post-checkout';

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    parent::configure();
    $this
      ->addArgument(
        'refPrevious',
        InputArgument::REQUIRED,
        'The ref of the previous HEAD.',
      )
      ->addArgument(
        'refHead',
        InputArgument::REQUIRED,
        'The ref of the new HEAD (which may or may not have changed).',
      )
      ->addArgument(
        'isBranchCheckout',
        InputArgument::OPTIONAL,
        'Flag indicating whether the checkout was a branch checkout (changing branches = 1) or a file checkout (retrieving a file from the index = 0)',
      )
    ;
  }

}
