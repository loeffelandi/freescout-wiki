<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\BookStack\BookStackProvider;
use Modules\Wiki\Knowledge\Confluence\ConfluenceProvider;
use Modules\Wiki\Knowledge\Docmost\DocmostProvider;
use Modules\Wiki\Knowledge\Fake\FakeProvider;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;

$registry = new ProviderRegistry();
$registry->register(new FakeProvider());
$registry->register(new OutlineProvider());
$registry->register(new DocmostProvider());
$registry->register(new BookStackProvider());
$registry->register(new ConfluenceProvider());

expect('fake registered', $registry->get('fake') instanceof FakeProvider);
expect('outline registered', $registry->get('outline') instanceof OutlineProvider);
expect('docmost registered', $registry->get('docmost') instanceof DocmostProvider);
expect('bookstack registered', $registry->get('bookstack') instanceof BookStackProvider);
expect('confluence registered', $registry->get('confluence') instanceof ConfluenceProvider);
expect('fake has renderHtml', method_exists($registry->get('fake'), 'renderHtml'));
expect('outline has readerCssClass', $registry->get('outline')->readerCssClass() === 'wiki-provider-outline');
expect('outline not beta', $registry->get('outline')->isBeta() === false);
expect('docmost is beta', $registry->get('docmost')->isBeta() === true);

$choices = $registry->choices();
expect('outline choice plain', ($choices['outline'] ?? '') === 'Outline');
expect('docmost choice beta', strpos($choices['docmost'] ?? '', '(Beta)') !== false);
expect('bookstack choice beta', strpos($choices['bookstack'] ?? '', '(Beta)') !== false);
expect('confluence choice beta', strpos($choices['confluence'] ?? '', '(Beta)') !== false);

$coreFile = file_get_contents(dirname(__DIR__).'/Support/TeamAccess.php');
expect('core does not import Outline client', strpos($coreFile, 'OutlineClient') === false);
expect('core does not import Outline provider', strpos($coreFile, 'Outline\\OutlineProvider') === false);

$registryFile = file_get_contents(dirname(__DIR__).'/Knowledge/ProviderRegistry.php');
expect('registry has no use Outline', strpos($registryFile, 'use Modules\\Wiki\\Knowledge\\Outline') === false);
$teamAccessUses = file_get_contents(dirname(__DIR__).'/Support/TeamAccess.php');
expect('TeamAccess has no Outline use', strpos($teamAccessUses, 'use Modules\\Wiki\\Knowledge\\Outline') === false);

$sp = file_get_contents(dirname(__DIR__).'/Providers/WikiServiceProvider.php');
expect('service registers docmost', strpos($sp, 'DocmostProvider') !== false);
expect('service registers bookstack', strpos($sp, 'BookStackProvider') !== false);
expect('service registers confluence', strpos($sp, 'ConfluenceProvider') !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All provider registry checks passed\n";
