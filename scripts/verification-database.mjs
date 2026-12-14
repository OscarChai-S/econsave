import { spawnSync } from 'node:child_process';

// Each suite supplies its disposable database name. Setup and cleanup scripts
// must also work before that database exists or after it has been removed.
const bridge = `
require getenv('ECONSAVE_APP_CONFIG');
require APP_PATH . '/core/database.php';
$input = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
if ($input['mode'] === 'script') {
    db_connect(null, true)->exec($input['sql']);
    echo 'true';
} else {
    $connection = db_connect();
    $statement = $connection->prepare($input['sql']);
    foreach ($input['parameters'] as $index => $value) {
        $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $statement->bindValue($index + 1, $value, $value === null ? PDO::PARAM_NULL : $type);
    }
    $statement->execute();
    $result = $statement->columnCount() ? $statement->fetchAll()
        : ['id' => (int)$connection->lastInsertId(), 'affected' => $statement->rowCount()];
    echo json_encode($result, JSON_THROW_ON_ERROR);
}
`;

export function verificationQuery(php, environment) {
    return function query(sql, parameters = [], mode = 'query') {
        const result = spawnSync(php, ['-r', bridge], {
            env: environment, input: JSON.stringify({ sql, parameters, mode }), encoding: 'utf8', windowsHide: true,
        });
        if (result.error) throw result.error;
        if (result.status !== 0) throw new Error(`Verification database operation failed: ${result.stderr}`);
        return JSON.parse(result.stdout);
    };
}
