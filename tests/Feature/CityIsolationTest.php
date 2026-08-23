<?php

namespace Tests\Feature;

use Tests\TestCase;

class CityIsolationTest extends TestCase
{
    public function test_city_named_routes_use_city_office_middleware()
    {
        $cityRoutes = collect(app('router')->getRoutes())->filter(function ($route) {
            $name = $route->getName();
            return $name && (strpos($name, 'city.') === 0 || $name === 'city');
        });

        $this->assertGreaterThan(0, $cityRoutes->count(), 'Expected named city routes');

        foreach ($cityRoutes as $route) {
            $middleware = method_exists($route, 'gatherMiddleware')
                ? $route->gatherMiddleware()
                : $route->middleware();
            $this->assertContains(
                'cityOffice',
                $middleware,
                $route->getName() . ' must use cityOffice'
            );
        }
    }

    public function test_student_list_is_not_a_city_office_route()
    {
        $route = app('router')->getRoutes()->getByName('student_list');
        if (!$route) {
            $this->markTestSkipped('student_list route not registered in this bootstrap.');
        }

        $middleware = method_exists($route, 'gatherMiddleware')
            ? $route->gatherMiddleware()
            : $route->middleware();
        $this->assertNotContains('cityOffice', $middleware);
    }

    public function test_school_scope_does_not_trust_query_string_for_city_view()
    {
        $source = file_get_contents(app_path('Scopes/SchoolScope.php'));
        $this->assertStringContainsString('cityCanActAsSchool', $source);
        $this->assertStringNotContainsString('cityCanViewSchool(request(\'school_id\'))', $source);
    }
}
