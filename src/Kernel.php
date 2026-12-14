<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    private function configureContainer(ContainerConfigurator $container): void
    {
        $config = __DIR__.'/../config';
        foreach ([$config.'/packages', $config.'/packages/'.$this->environment] as $directory) {
            foreach (glob($directory.'/*.yaml') as $file) {
                $container->import($file);
            }
        }
        $container->import($config.'/services.yaml');
        if (is_file($file = $config.'/services_'.$this->environment.'.yaml')) {
            $container->import($file);
        }
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $config = __DIR__.'/../config';
        foreach ([$config.'/routes/'.$this->environment, $config.'/routes'] as $directory) {
            foreach (glob($directory.'/*.yaml') as $file) {
                $routes->import($file);
            }
        }
        $routes->import($config.'/routes.yaml');
    }
}
