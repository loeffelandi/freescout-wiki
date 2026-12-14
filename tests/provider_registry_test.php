<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Knowledge\Fake\FakeProvider;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;

$registry = new ProviderRegistry();
$registry->register(new FakeProvider());
$registry->register(new OutlineProvider());

expect('fake registered', $registry->get('fake') instanceof FakeProvider);
expect('outline registered', $registry->get('outline') instanceof OutlineProvider);
expect('unknown missing', $registry->get('docmost') === null);
expect('fake has renderHtml', method_exists($registry->get('fake'), 'renderHtml'));
expect('outline has readerCssClass', $registry->get('outline')->readerCssClass() === 'wiki-provider-outline');

$coreFile = file_get_contents(dirname(__DIR__).'/Support/TeamAccess.php');
expect('core does not import Outline client', strpos($coreFile, 'OutlineClient') === false);
expect('core does not import Outline provider', strpos($coreFile, 'Outline\\OutlineProvider') === false);

$registryFile = file_get_contents(dirname(__DIR__).'/Knowledge/ProviderRegistry.php');
expect('registry has no use Outline', strpos($registryFile, 'use Modules\\Wiki\\Knowledge\\Outline') === false);
$teamAccessUses = file_get_contents(dirname(__DIR__).'/Support/TeamAccess.php');
expect('TeamAccess has no Outline use', strpos($teamAccessUses, 'use Modules\\Wiki\\Knowledge\\Outline') === false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All provider registry checks passed\n";
