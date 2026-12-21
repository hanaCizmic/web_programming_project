<?php
require_once __DIR__ . '/ResourceNotFoundException.php';

abstract class BaseService
{
    protected $dao;

    public function __construct($dao)
    {
        $this->dao = $dao;
    }

    public function getAll($actor)
    {
        $actor = $this->validatedActor($actor);
        $records = $this->isAdmin($actor)
            ? $this->dao->get_all()
            : $this->dao->get_all_for_user($actor['id']);
        return array_map([$this, 'formatRecord'], $records);
    }

    public function getById($id, $actor)
    {
        $actor = $this->validatedActor($actor);
        $id = $this->positiveInteger($id, 'id');
        $record = $this->isAdmin($actor)
            ? $this->dao->get_by_id($id)
            : $this->dao->get_by_id_for_user($id, $actor['id']);
        return $record === null ? null : $this->formatRecord($record);
    }

    public function create($payload, $actor)
    {
        $actor = $this->validatedActor($actor);
        $values = $this->validatePayload($payload, true, null, $actor);
        $created = $this->isAdmin($actor)
            ? $this->dao->add($values)
            : $this->dao->add_for_user($values, $actor['id']);
        if ($created === null) {
            throw new ResourceNotFoundException();
        }

        $record = $this->getRecordForActor($created['id'], $actor);
        return $this->formatRecord($record === null ? $created : $record);
    }

    public function update($id, $payload, $actor)
    {
        $actor = $this->validatedActor($actor);
        $id = $this->positiveInteger($id, 'id');
        $existing = $this->getRecordForActor($id, $actor);
        if ($existing === null) {
            return null;
        }

        $values = $this->validatePayload($payload, false, $existing, $actor);
        if ($this->isAdmin($actor)) {
            $this->dao->update($values, $id);
        } else {
            $this->dao->update_for_user($values, $id, $actor['id']);
        }
        $record = $this->getRecordForActor($id, $actor);
        return $record === null ? null : $this->formatRecord($record);
    }

    public function delete($id, $actor)
    {
        $actor = $this->validatedActor($actor);
        $id = $this->positiveInteger($id, 'id');
        return $this->isAdmin($actor)
            ? $this->dao->delete($id) > 0
            : $this->dao->delete_for_user($id, $actor['id']) > 0;
    }

    abstract protected function validatePayload($payload, $creating, $existing = null, $actor = null);

    protected function validatedActor($actor)
    {
        if (!is_array($actor)
            || !isset($actor['id'], $actor['role'])
            || !in_array($actor['role'], ['user', 'admin'], true)
        ) {
            throw new InvalidArgumentException('An authenticated user is required.');
        }

        $actor['id'] = $this->positiveInteger($actor['id'], 'user id');
        return $actor;
    }

    protected function isAdmin(array $actor)
    {
        return $actor['role'] === 'admin';
    }

    protected function assertTripAccessible($tripDao, $tripId, array $actor)
    {
        $trip = $tripDao->get_by_id($tripId);
        if ($trip === null) {
            throw new InvalidArgumentException('trip_id does not identify an existing trip.');
        }
        if (!$this->isAdmin($actor) && (int) $trip['user_id'] !== (int) $actor['id']) {
            throw new ResourceNotFoundException();
        }
    }

    private function getRecordForActor($id, array $actor)
    {
        return $this->isAdmin($actor)
            ? $this->dao->get_by_id($id)
            : $this->dao->get_by_id_for_user($id, $actor['id']);
    }

    protected function formatRecord(array $record)
    {
        return $record;
    }

    protected function assertFields($payload, array $allowed, array $required = [], $creating = false)
    {
        if (!is_array($payload)) {
            throw new InvalidArgumentException('Request body must be a JSON object.');
        }

        $unknown = array_diff(array_keys($payload), $allowed);
        if ($unknown) {
            throw new InvalidArgumentException('Unknown field: ' . reset($unknown));
        }

        if ($creating) {
            foreach ($required as $field) {
                if (!array_key_exists($field, $payload) || $payload[$field] === null) {
                    throw new InvalidArgumentException($field . ' is required.');
                }
            }
        }

        if (!$creating && count($payload) === 0) {
            throw new InvalidArgumentException('At least one field is required.');
        }

        return $payload;
    }

    protected function requiredString($value, $field, $maxLength)
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' must be a string.');
        }

        $value = trim($value);
        if ($value === '') {
            throw new InvalidArgumentException($field . ' cannot be empty.');
        }
        if ($this->stringLength($value, $field) > $maxLength) {
            throw new InvalidArgumentException($field . ' exceeds the maximum length.');
        }

        return $value;
    }

    protected function optionalString($value, $field, $maxLength)
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' must be a string or null.');
        }

        $value = trim($value);
        if ($this->stringLength($value, $field) > $maxLength) {
            throw new InvalidArgumentException($field . ' exceeds the maximum length.');
        }

        return $value;
    }

    protected function stringLength($value, $field)
    {
        if (preg_match('//u', $value) !== 1) {
            throw new InvalidArgumentException($field . ' must contain valid UTF-8 text.');
        }

        return preg_match_all('/./us', $value);
    }

    protected function positiveInteger($value, $field)
    {
        if (!is_int($value) && (!is_string($value) || !ctype_digit($value))) {
            throw new InvalidArgumentException($field . ' must be a positive integer.');
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer < 1) {
            throw new InvalidArgumentException($field . ' must be a positive integer.');
        }

        return $integer;
    }

    protected function dateValue($value, $field)
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' must use YYYY-MM-DD format.');
        }

        $date = DateTime::createFromFormat('!Y-m-d', $value);
        $errors = DateTime::getLastErrors();
        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException($field . ' must use a valid YYYY-MM-DD date.');
        }

        return $value;
    }

    protected function optionalText($value, $field, $maxBytes)
    {
        $value = $this->optionalString($value, $field, $maxBytes);
        if ($value !== null && strlen($value) > $maxBytes) {
            throw new InvalidArgumentException($field . ' exceeds the maximum byte length.');
        }

        return $value;
    }

    protected function timeValue($value, $field)
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException($field . ' must use HH:MM or HH:MM:SS format.');
        }

        $format = strlen($value) === 5 ? '!H:i' : '!H:i:s';
        $time = DateTime::createFromFormat($format, $value);
        $errors = DateTime::getLastErrors();
        if ($time === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
        ) {
            throw new InvalidArgumentException($field . ' must be a valid time.');
        }

        return $time->format('H:i:s');
    }

    protected function currencyValue($value)
    {
        if (!is_string($value) || !preg_match('/^[A-Za-z]{3}$/', $value)) {
            throw new InvalidArgumentException('currency must be a three-letter code.');
        }

        return strtoupper($value);
    }

    protected function moneyValue($value, $field)
    {
        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new InvalidArgumentException($field . ' must be a number.');
        }

        $amount = (float) $value;
        if ($amount < 0 || $amount > 99999999.99 || round($amount, 2) != $amount) {
            throw new InvalidArgumentException($field . ' must be between 0 and 99999999.99 with at most two decimals.');
        }

        return number_format($amount, 2, '.', '');
    }
}
