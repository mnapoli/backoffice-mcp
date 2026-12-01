<?php declare(strict_types=1);

namespace BackofficeMcp\Tests;

use BackofficeMcp\Catalog;
use BackofficeMcp\Filter;
use BackofficeMcp\Resource;
use BackofficeMcp\Tests\Fixtures\ComputedColumnServer;
use BackofficeMcp\Tests\Fixtures\Team;
use BackofficeMcp\Tools\CountTool;
use BackofficeMcp\Tools\QueryTool;
use BackofficeMcp\Tools\SchemaTool;
use Illuminate\Testing\Fluent\AssertableJson;
use LogicException;

class ScopeFilterTest extends TestCase
{
    public function test_it_filters_a_computed_column_through_a_scope(): void
    {
        $withSecret = Team::create(['name' => 'Acme', 'secret' => 'hunter2']);
        $withoutSecret = Team::create(['name' => 'Globex']);

        ComputedColumnServer::tool(QueryTool::class, ['resource' => 'teams', 'filter' => ['has_secret' => true]])
            ->assertOk()
            ->assertDontSee('hunter2')
            ->assertStructuredContent(fn(AssertableJson $json) => $json
                ->where('returned', 1)
                ->where('rows.0.id', $withSecret->id)
                ->where('rows.0.has_secret', true)
                ->missing('rows.0.secret')
                ->etc());

        // Query strings only carry strings: "false" is read as the boolean
        ComputedColumnServer::tool(QueryTool::class, ['resource' => 'teams', 'filter' => ['has_secret' => 'false']])
            ->assertOk()
            ->assertStructuredContent(fn(AssertableJson $json) => $json
                ->where('returned', 1)
                ->where('rows.0.id', $withoutSecret->id)
                ->where('rows.0.has_secret', false)
                ->etc());

        ComputedColumnServer::tool(CountTool::class, ['resource' => 'teams', 'filter' => ['has_secret' => false]])
            ->assertOk()
            ->assertStructuredContent(['resource' => 'teams', 'count' => 1]);
    }

    public function test_the_scope_gets_a_list_as_its_only_argument(): void
    {
        Team::create(['name' => 'Acme']);
        Team::create(['name' => 'Globex']);
        Team::create(['name' => 'Initech']);

        ComputedColumnServer::tool(QueryTool::class, ['resource' => 'teams', 'filter' => ['name_in' => 'Acme,Initech']])
            ->assertOk()
            ->assertStructuredContent(fn(AssertableJson $json) => $json
                ->where('returned', 2)
                ->where('rows.0.name', 'Acme')
                ->where('rows.1.name', 'Initech')
                ->etc());
    }

    public function test_the_schema_lists_scope_filters_including_those_named_after_no_column(): void
    {
        ComputedColumnServer::tool(SchemaTool::class)
            ->assertOk()
            ->assertStructuredContent(fn(AssertableJson $json) => $json
                ->where('resources.teams.columns.has_secret', 'computed')
                ->where('resources.teams.filters.has_secret', 'scope')
                ->where('resources.teams.filters.name_in', 'scope')
                ->missing('resources.teams.columns.name_in')
                ->etc());
    }

    public function test_it_refuses_to_declare_a_scope_filter_without_its_scope(): void
    {
        $catalog = new Catalog([Resource::for(Team::class)->columns('id', 'masked_secret')->scopeFilter('masked_secret', 'maskedSecret')], 25);
        $this->expectExceptionObject(new LogicException(sprintf('The filter "masked_secret" of resource "teams" calls the scope "maskedSecret", which the model "%s" does not have.', Team::class)));
        $catalog->query($catalog->find('teams'));
    }

    public function test_a_filter_declared_again_replaces_the_previous_one(): void
    {
        $resource = Resource::for(Team::class)->columns('id', 'name')
            ->scopeFilter('name', 'nameIn')
            ->filter('name', Filter::Exact);
        $this->assertSame(['name' => Filter::Exact], $resource->getFilters());
        $this->assertSame([], $resource->getScopeFilters());

        $resource->scopeFilter('name', 'nameIn');
        $this->assertSame([], $resource->getFilters());
        $this->assertSame(['name' => 'nameIn'], $resource->getScopeFilters());
    }

    public function test_a_scope_filter_does_not_make_a_computed_column_sortable(): void
    {
        Team::create(['name' => 'Acme']);

        ComputedColumnServer::tool(QueryTool::class, ['resource' => 'teams', 'sort' => ['has_secret']])->assertHasErrors();
    }
}
