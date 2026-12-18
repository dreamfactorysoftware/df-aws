<?php

use DreamFactory\Core\Aws\Models\RedshiftDbConfig;
use DreamFactory\Core\Aws\Services\RedshiftDb;
use DreamFactory\Core\Exceptions\ServiceUnavailableException;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

/**
 * Redshift connection values while DF_SCRIPTING_DISABLE turns off all scripting.
 */
class RedshiftScriptingSettingTest extends TestCase
{
    /** @var Container|null */
    protected $previous;

    protected function setUp(): void
    {
        parent::setUp();

        $this->previous = Container::getInstance();
        $app = new Container();
        Container::setInstance($app);
        $app->instance('config', new Repository(['df' => ['scripting' => ['disable' => null]]]));
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->previous);

        parent::tearDown();
    }

    protected function model(array $connection)
    {
        $model = new RedshiftDbConfig();
        foreach ($connection as $field => $value) {
            $model->setAttribute($field, $value);
        }

        return $model;
    }

    public function testConnectionValues()
    {
        $allowed = ['host' => 'cluster.example.com', 'port' => 5439, 'database' => 'dev', 'sslmode' => 'require'];
        $refused = [
            'host'     => 'cluster.example.com sslkey=/tmp/e.so:k',
            'port'     => '5439;sslmode=disable',
            'database' => "dev\nsslcert=/tmp/c.pem",
            'sslmode'  => "require'",
        ];

        foreach ($refused as $field => $value) {
            $model = $this->model(array_merge($allowed, [$field => $value]));
            $this->assertTrue($model->validate($model->getAttributes()), "setting not set: $field");
        }

        config(['df.scripting.disable' => 'all']);
        $model = $this->model($allowed);
        $this->assertTrue($model->validate($model->getAttributes()));
        $model = $this->model(['host' => '{rs_host}', 'database' => '{rs_db}']);
        $this->assertTrue($model->validate($model->getAttributes()), 'lookups are checked when the service connects');
        $config = $allowed;
        RedshiftDb::adaptConfig($config);
        $this->assertSame('redshift', $config['driver']);

        foreach ($refused as $field => $value) {
            $model = $this->model(array_merge($allowed, [$field => $value]));
            try {
                $model->validate($model->getAttributes());
                $this->fail("refused on save: $field");
            } catch (ServiceUnavailableException $ex) {
                $this->assertSame(
                    "A PostgreSQL connection value ($field) with a space, ';', a single quote or a backslash " .
                    'is not available while all scripting is disabled for this instance.',
                    $ex->getMessage()
                );
            }
            $config = array_merge($allowed, [$field => $value]);
            try {
                RedshiftDb::adaptConfig($config);
                $this->fail("refused on connect: $field");
            } catch (ServiceUnavailableException $ex) {
                $this->assertSame(503, $ex->getStatusCode());
            }
        }
    }
}
