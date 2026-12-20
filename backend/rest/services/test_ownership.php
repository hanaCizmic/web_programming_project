<?php
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/TripService.php';
require_once __DIR__ . '/DestinationService.php';
require_once __DIR__ . '/ActivityService.php';
require_once __DIR__ . '/ExpenseService.php';
require_once __DIR__ . '/PackingItemService.php';
require_once __DIR__ . '/ResourceNotFoundException.php';
require_once __DIR__ . '/../dao/DestinationDao.php';
require_once __DIR__ . '/../dao/ActivityDao.php';
require_once __DIR__ . '/../dao/ExpenseDao.php';
require_once __DIR__ . '/../dao/PackingItemDao.php';
require_once __DIR__ . '/../dao/TripDao.php';

function ownership_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException('TEST FAILED: ' . $message);
    }

    echo '[PASS] ' . $message . PHP_EOL;
}

function ownership_check_not_found(callable $action, $message)
{
    try {
        $action();
    } catch (ResourceNotFoundException $exception) {
        ownership_check(true, $message);
        return;
    }

    ownership_check(false, $message);
}

function ownership_has_id(array $records, $id)
{
    foreach ($records as $record) {
        if ((int) $record['id'] === (int) $id) {
            return true;
        }
    }

    return false;
}

if (isset($argv[1]) && $argv[1] === '--concurrent-packing-update') {
    try {
        $dao = new PackingItemDao();
        fwrite(STDOUT, "READY\n");
        fflush(STDOUT);
        $updated = $dao->update_for_user(
            ['item_name' => 'Concurrent unauthorized update'],
            (int) $argv[2],
            (int) $argv[3]
        );
        fwrite(STDOUT, 'RESULT=' . $updated . "\n");
        exit($updated === 0 ? 0 : 1);
    } catch (Throwable $exception) {
        fwrite(STDERR, $exception->getMessage() . "\n");
        exit(2);
    }
}

$destinationDao = new DestinationDao();
$activityDao = new ActivityDao();
$expenseDao = new ExpenseDao();
$packingItemDao = new PackingItemDao();
$userDao = new UserDao();
$userService = new UserService();
$tripService = new TripService();
$destinationService = new DestinationService();
$activityService = new ActivityService();
$expenseService = new ExpenseService();
$packingItemService = new PackingItemService();
$tripDao = new TripDao();

$userIds = [];
$tripIds = [];
$testFailed = false;

try {
    $suffix = bin2hex(random_bytes(6));
    $userA = $userService->register([
        'name' => 'Ownership Test A',
        'email' => 'ownership-a-' . $suffix . '@tripmate.test',
        'password' => 'OwnershipTest123!'
    ]);
    $userIds[] = (int) $userA['id'];
    $actorA = ['id' => (int) $userA['id'], 'role' => 'user'];

    $userB = $userService->register([
        'name' => 'Ownership Test B',
        'email' => 'ownership-b-' . $suffix . '@tripmate.test',
        'password' => 'OwnershipTest123!'
    ]);
    $userIds[] = (int) $userB['id'];
    $actorB = ['id' => (int) $userB['id'], 'role' => 'user'];

    $admin = $userService->register([
        'name' => 'Ownership Test Admin',
        'email' => 'ownership-admin-' . $suffix . '@tripmate.test',
        'password' => 'OwnershipTest123!'
    ]);
    $userIds[] = (int) $admin['id'];
    $adminActor = ['id' => (int) $admin['id'], 'role' => 'admin'];

    $tripA = $tripService->create([
        'user_id' => $actorB['id'],
        'name' => 'Ownership Trip A',
        'destination' => 'Rome',
        'start_date' => '2030-07-10',
        'end_date' => '2030-07-17'
    ], $actorA);
    $tripIds[] = (int) $tripA['id'];
    ownership_check(
        (int) $tripA['user_id'] === $actorA['id'],
        'Trip creation ignores a client-supplied owner ID'
    );

    $tripB = $tripService->create([
        'name' => 'Ownership Trip B',
        'destination' => 'Paris',
        'start_date' => '2030-08-10',
        'end_date' => '2030-08-17'
    ], $actorB);
    $tripIds[] = (int) $tripB['id'];

    $tripA = $tripService->update($tripA['id'], ['name' => 'Owner A trip updated'], $actorA);
    ownership_check(
        $tripA['name'] === 'Owner A trip updated',
        'Regular users can update their own trip'
    );
    ownership_check(
        count($tripService->getAll($actorA)) === 1,
        'Regular users only list their own trips'
    );
    ownership_check(
        $tripService->getById($tripB['id'], $actorA) === null,
        'Regular users cannot read another user trip'
    );
    ownership_check(
        $tripService->update($tripB['id'], ['name' => 'Unauthorized change'], $actorA) === null,
        'Regular users cannot update another user trip'
    );
    ownership_check(
        $tripService->getById($tripB['id'], $actorB)['name'] === 'Ownership Trip B',
        'Unauthorized trip update leaves the owner record unchanged'
    );
    ownership_check(
        $tripService->delete($tripB['id'], $actorA) === false,
        'Regular users cannot delete another user trip'
    );

    try {
        $tripService->update($tripA['id'], ['user_id' => $actorB['id']], $actorA);
        ownership_check(false, 'Regular users cannot transfer trip ownership');
    } catch (InvalidArgumentException $exception) {
        ownership_check(true, 'Regular users cannot transfer trip ownership');
    }
    try {
        $tripDao->update_for_user(['user_id' => $actorB['id']], $tripA['id'], $actorA['id']);
        ownership_check(false, 'Trip DAO rejects regular-user ownership changes');
    } catch (InvalidArgumentException $exception) {
        ownership_check(true, 'Trip DAO rejects regular-user ownership changes');
    }
    try {
        $userDao->update_for_user(['role' => 'admin'], $actorA['id'], $actorA['id']);
        ownership_check(false, 'User DAO rejects regular-user role changes');
    } catch (InvalidArgumentException $exception) {
        ownership_check(true, 'User DAO rejects regular-user role changes');
    }

    $destinationA = $destinationService->create([
        'trip_id' => $tripA['id'],
        'name' => 'Owner A destination'
    ], $actorA);
    $destinationB = $destinationService->create([
        'trip_id' => $tripB['id'],
        'name' => 'Owner B destination'
    ], $actorB);

    $destinationA = $destinationService->update(
        $destinationA['id'],
        ['name' => 'Owner A destination updated'],
        $actorA
    );
    ownership_check(
        $destinationA['name'] === 'Owner A destination updated',
        'Regular users can update their own destination'
    );
    ownership_check(
        !ownership_has_id($destinationService->getAll($actorA), $destinationB['id']),
        'Destination lists are scoped to trip ownership'
    );
    ownership_check(
        $destinationService->getById($destinationB['id'], $actorA) === null,
        'Regular users cannot read another user destination'
    );
    ownership_check(
        $destinationService->update($destinationB['id'], ['name' => 'Unauthorized'], $actorA) === null,
        'Regular users cannot update another user destination'
    );
    ownership_check(
        $destinationService->getById($destinationB['id'], $actorB)['name'] === 'Owner B destination',
        'Unauthorized destination update leaves the owner record unchanged'
    );
    ownership_check(
        $destinationService->delete($destinationB['id'], $actorA) === false,
        'Regular users cannot delete another user destination'
    );
    ownership_check_not_found(function () use ($destinationService, $tripB, $actorA) {
        $destinationService->create([
            'trip_id' => $tripB['id'],
            'name' => 'Unauthorized destination'
        ], $actorA);
    }, 'Regular users cannot add a destination to another user trip');
    ownership_check_not_found(function () use ($destinationService, $destinationA, $tripB, $actorA) {
        $destinationService->update(
            $destinationA['id'],
            ['trip_id' => $tripB['id']],
            $actorA
        );
    }, 'Regular users cannot move their destination to another user trip');
    ownership_check(
        $destinationDao->update_for_user(
            ['trip_id' => $tripB['id']],
            $destinationA['id'],
            $actorA['id']
        ) === 0,
        'Destination DAO rejects reassignment to another user trip'
    );

    $activityA = $activityService->create([
        'trip_id' => $tripA['id'],
        'destination_id' => $destinationA['id'],
        'title' => 'Owner A activity',
        'activity_date' => '2030-07-11'
    ], $actorA);
    $activityB = $activityService->create([
        'trip_id' => $tripB['id'],
        'destination_id' => $destinationB['id'],
        'title' => 'Owner B activity',
        'activity_date' => '2030-08-11'
    ], $actorB);

    $activityA = $activityService->update(
        $activityA['id'],
        ['title' => 'Owner A activity updated'],
        $actorA
    );
    ownership_check(
        $activityA['title'] === 'Owner A activity updated',
        'Regular users can update their own activity'
    );
    ownership_check(
        !ownership_has_id($activityService->getAll($actorA), $activityB['id']),
        'Activity lists are scoped to trip ownership'
    );
    ownership_check(
        $activityService->getById($activityB['id'], $actorA) === null,
        'Regular users cannot read another user activity'
    );
    ownership_check(
        $activityService->update($activityB['id'], ['title' => 'Unauthorized'], $actorA) === null,
        'Regular users cannot update another user activity'
    );
    ownership_check(
        $activityService->getById($activityB['id'], $actorB)['title'] === 'Owner B activity',
        'Unauthorized activity update leaves the owner record unchanged'
    );
    ownership_check(
        $activityService->delete($activityB['id'], $actorA) === false,
        'Regular users cannot delete another user activity'
    );
    ownership_check_not_found(function () use ($activityService, $tripB, $actorA) {
        $activityService->create([
            'trip_id' => $tripB['id'],
            'title' => 'Unauthorized activity',
            'activity_date' => '2030-08-12'
        ], $actorA);
    }, 'Regular users cannot add an activity to another user trip');
    ownership_check_not_found(function () use ($activityService, $tripA, $destinationB, $actorA) {
        $activityService->create([
            'trip_id' => $tripA['id'],
            'destination_id' => $destinationB['id'],
            'title' => 'Unauthorized destination reference',
            'activity_date' => '2030-07-12'
        ], $actorA);
    }, 'Regular users cannot associate activities with another user destination');
    ownership_check_not_found(function () use ($activityService, $activityA, $tripB, $actorA) {
        $activityService->update($activityA['id'], ['trip_id' => $tripB['id']], $actorA);
    }, 'Regular users cannot move their activity to another user trip');
    ownership_check(
        $activityDao->update_for_user(
            ['trip_id' => $tripA['id'], 'destination_id' => $destinationB['id']],
            $activityA['id'],
            $actorA['id']
        ) === 0,
        'Activity DAO rejects a destination outside the target trip'
    );
    ownership_check(
        $activityDao->update_for_user(
            ['trip_id' => $tripB['id'], 'destination_id' => $destinationB['id']],
            $activityA['id'],
            $actorA['id']
        ) === 0,
        'Activity DAO rejects reassignment to another user trip'
    );

    $expenseA = $expenseService->create([
        'trip_id' => $tripA['id'],
        'category' => 'Food',
        'amount' => 20,
        'expense_date' => '2030-07-11'
    ], $actorA);
    $expenseB = $expenseService->create([
        'trip_id' => $tripB['id'],
        'category' => 'Food',
        'amount' => 30,
        'expense_date' => '2030-08-11'
    ], $actorB);

    $expenseA = $expenseService->update($expenseA['id'], ['amount' => 25], $actorA);
    ownership_check(
        (float) $expenseA['amount'] === 25.0,
        'Regular users can update their own expense'
    );
    ownership_check(
        !ownership_has_id($expenseService->getAll($actorA), $expenseB['id']),
        'Expense lists are scoped to trip ownership'
    );
    ownership_check(
        $expenseService->getById($expenseB['id'], $actorA) === null,
        'Regular users cannot read another user expense'
    );
    ownership_check(
        $expenseService->update($expenseB['id'], ['amount' => 40], $actorA) === null,
        'Regular users cannot update another user expense'
    );
    ownership_check(
        (float) $expenseService->getById($expenseB['id'], $actorB)['amount'] === 30.0,
        'Unauthorized expense update leaves the owner record unchanged'
    );
    ownership_check(
        $expenseService->delete($expenseB['id'], $actorA) === false,
        'Regular users cannot delete another user expense'
    );
    ownership_check_not_found(function () use ($expenseService, $tripB, $actorA) {
        $expenseService->create([
            'trip_id' => $tripB['id'],
            'category' => 'Food',
            'amount' => 10,
            'expense_date' => '2030-08-12'
        ], $actorA);
    }, 'Regular users cannot add an expense to another user trip');
    ownership_check_not_found(function () use ($expenseService, $expenseA, $tripB, $actorA) {
        $expenseService->update($expenseA['id'], ['trip_id' => $tripB['id']], $actorA);
    }, 'Regular users cannot move their expense to another user trip');
    ownership_check(
        $expenseDao->update_for_user(
            ['trip_id' => $tripB['id']],
            $expenseA['id'],
            $actorA['id']
        ) === 0,
        'Expense DAO rejects reassignment to another user trip'
    );

    $packingA = $packingItemService->create([
        'trip_id' => $tripA['id'],
        'item_name' => 'Owner A item'
    ], $actorA);
    $packingB = $packingItemService->create([
        'trip_id' => $tripB['id'],
        'item_name' => 'Owner B item'
    ], $actorB);

    $packingA = $packingItemService->update(
        $packingA['id'],
        ['is_packed' => 1],
        $actorA
    );
    ownership_check(
        (int) $packingA['is_packed'] === 1,
        'Regular users can update their own packing item'
    );
    ownership_check(
        !ownership_has_id($packingItemService->getAll($actorA), $packingB['id']),
        'Packing-item lists are scoped to trip ownership'
    );
    ownership_check(
        $packingItemService->getById($packingB['id'], $actorA) === null,
        'Regular users cannot read another user packing item'
    );
    ownership_check(
        $packingItemService->update($packingB['id'], ['is_packed' => 1], $actorA) === null,
        'Regular users cannot update another user packing item'
    );
    ownership_check(
        (int) $packingItemService->getById($packingB['id'], $actorB)['is_packed'] === 0,
        'Unauthorized packing-item update leaves the owner record unchanged'
    );
    ownership_check(
        $packingItemService->delete($packingB['id'], $actorA) === false,
        'Regular users cannot delete another user packing item'
    );
    ownership_check_not_found(function () use ($packingItemService, $tripB, $actorA) {
        $packingItemService->create([
            'trip_id' => $tripB['id'],
            'item_name' => 'Unauthorized item'
        ], $actorA);
    }, 'Regular users cannot add a packing item to another user trip');
    ownership_check_not_found(function () use ($packingItemService, $packingA, $tripB, $actorA) {
        $packingItemService->update($packingA['id'], ['trip_id' => $tripB['id']], $actorA);
    }, 'Regular users cannot move their packing item to another user trip');
    ownership_check(
        $packingItemDao->update_for_user(
            ['trip_id' => $tripB['id']],
            $packingA['id'],
            $actorA['id']
        ) === 0,
        'Packing-item DAO rejects reassignment to another user trip'
    );

    ownership_check(
        count($tripService->getAll($adminActor)) >= 2
            && count($userService->getAll($adminActor)) >= 3
            && ownership_has_id($destinationService->getAll($adminActor), $destinationB['id'])
            && ownership_has_id($activityService->getAll($adminActor), $activityB['id'])
            && ownership_has_id($expenseService->getAll($adminActor), $expenseB['id'])
            && ownership_has_id($packingItemService->getAll($adminActor), $packingB['id']),
        'Admins can access all users and all trip-associated entities'
    );

    $adminUpdatedTrip = $tripService->update(
        $tripB['id'],
        ['name' => 'Admin updated trip'],
        $adminActor
    );
    ownership_check(
        $adminUpdatedTrip !== null && $adminUpdatedTrip['name'] === 'Admin updated trip',
        'Admins can modify another user trip'
    );
    ownership_check(
        $destinationService->update($destinationB['id'], ['name' => 'Admin destination'], $adminActor)['name']
            === 'Admin destination'
            && $activityService->update($activityB['id'], ['title' => 'Admin activity'], $adminActor)['title']
                === 'Admin activity'
            && (float) $expenseService->update(
                $expenseB['id'],
                ['amount' => 35],
                $adminActor
            )['amount'] === 35.0
            && (int) $packingItemService->update(
                $packingB['id'],
                ['is_packed' => 1],
                $adminActor
            )['is_packed'] === 1,
        'Admins can modify another user associated entities'
    );

    ownership_check(
        $packingItemService->delete($packingB['id'], $adminActor)
            && $packingItemService->getById($packingB['id'], $actorB) === null,
        'Admins can delete another user associated entities'
    );
    ownership_check(
        $destinationService->delete($destinationA['id'], $actorA)
            && $activityService->delete($activityA['id'], $actorA)
            && $expenseService->delete($expenseA['id'], $actorA)
            && $packingItemService->delete($packingA['id'], $actorA),
        'Regular users can delete their own associated entities'
    );
    ownership_check(
        $tripService->delete($tripA['id'], $actorA),
        'Regular users can delete their own trip'
    );
    ownership_check(
        $tripService->delete($tripB['id'], $adminActor),
        'Admins can delete another user trip'
    );
    $adminUpdatedUser = $userService->update(
        $actorB['id'],
        ['role' => 'admin'],
        $adminActor
    );
    ownership_check(
        $adminUpdatedUser !== null && $adminUpdatedUser['role'] === 'admin',
        'Admins can update another user role'
    );
    ownership_check(
        $userService->update($actorB['id'], ['role' => 'user'], $adminActor)['role'] === 'user',
        'Admins can restore another user role'
    );

    $raceTrip = $tripService->create([
        'name' => 'Concurrent Ownership Trip',
        'destination' => 'Test',
        'start_date' => '2030-09-10',
        'end_date' => '2030-09-11'
    ], $actorA);
    $tripIds[] = (int) $raceTrip['id'];
    $racePackingItem = $packingItemService->create([
        'trip_id' => $raceTrip['id'],
        'item_name' => 'Concurrent ownership item'
    ], $actorA);

    $raceConnection = new PDO(
        'mysql:host=' . Config::DB_HOST() . ';port=' . Config::DB_PORT()
            . ';dbname=' . Config::DB_NAME() . ';charset=utf8mb4',
        Config::DB_USER(),
        Config::DB_PASSWORD(),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $raceConnection->beginTransaction();
    $lockTrip = $raceConnection->prepare('SELECT id FROM trips WHERE id = :id FOR UPDATE');
    $lockTrip->execute(['id' => $raceTrip['id']]);
    ownership_check($lockTrip->fetchColumn() !== false, 'Concurrent test holds the trip ownership lock');

    $process = proc_open(
        [PHP_BINARY, __FILE__, '--concurrent-packing-update', (string) $racePackingItem['id'], (string) $actorA['id']],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ],
        $pipes,
        null,
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        $raceConnection->rollBack();
        throw new RuntimeException('Could not start concurrent ownership test worker.');
    }
    fclose($pipes[0]);
    $workerReady = trim(fgets($pipes[1]));
    if ($workerReady !== 'READY') {
        $raceConnection->rollBack();
        throw new RuntimeException('Concurrent ownership test worker did not become ready.');
    }
    usleep(300000);
    $workerStatus = proc_get_status($process);
    if (!$workerStatus['running']) {
        $workerOutput = stream_get_contents($pipes[1]);
        $workerError = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);
        $raceConnection->rollBack();
        throw new RuntimeException(
            'Concurrent child update did not wait for the trip lock. ' . $workerOutput . $workerError
        );
    }

    $transferTrip = $raceConnection->prepare('UPDATE trips SET user_id = :user_id WHERE id = :id');
    $transferTrip->execute(['user_id' => $actorB['id'], 'id' => $raceTrip['id']]);
    $raceConnection->commit();

    $workerOutput = stream_get_contents($pipes[1]);
    $workerError = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $workerExit = proc_close($process);
    ownership_check(
        $workerExit === 0
            && trim($workerOutput) === 'RESULT=0'
            && $workerError === '',
        'Concurrent ownership transfer blocks and rejects the stale child update'
    );
    ownership_check(
        $packingItemDao->delete_for_user($racePackingItem['id'], $actorA['id']) === 0,
        'Former owner cannot delete a child after trip ownership changes'
    );
    ownership_check(
        $userService->delete($actorA['id'], $adminActor),
        'Admins can delete another user'
    );

    echo 'All ownership tests passed.' . PHP_EOL;
} catch (Throwable $exception) {
    echo '[ERROR] ' . $exception->getMessage() . PHP_EOL;
    $testFailed = true;
} finally {
    foreach ($tripIds as $tripId) {
        $tripDao->delete($tripId);
    }
    foreach ($userIds as $userId) {
        $userService->delete($userId, ['id' => $userId, 'role' => 'admin']);
    }
}

if ($testFailed) {
    exit(1);
}
