<?php

declare(strict_types=1);

namespace Drupal\Tests\opening_hours\Unit\Hook;

use Drupal\config_ignore\ConfigIgnoreConfig;
use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\opening_hours\Hook\OpeningHoursHooks;
use Drupal\Tests\UnitTestCase;

/**
 * @coversDefaultClass \Drupal\opening_hours\Hook\OpeningHoursHooks
 * @group opening_hours
 */
class OpeningHoursHooksTest extends UnitTestCase {

  /**
   * @covers ::configIgnoreIgnoredAlter
   */
  public function testConfigImportsNeverUpdateTheHours(): void {
    $ignored = new ConfigIgnoreConfig('simple', ['system.site']);
    $hooks = new OpeningHoursHooks($this->createMock(ExtensionPathResolver::class));
    $hooks->configIgnoreIgnoredAlter($ignored);

    $this->assertSame(['opening_hours.settings', 'system.site'], $ignored->getList('import', 'update'));
    $this->assertSame(['system.site'], $ignored->getList('import', 'create'));
    $this->assertSame(['system.site'], $ignored->getList('import', 'delete'));
    $this->assertSame(['system.site'], $ignored->getList('export', 'update'));
  }

}
