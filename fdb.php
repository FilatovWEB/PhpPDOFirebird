<?php

/**
 * Base class for creating database models (PHP, Firebird, PDO)
 * Need PHP 8.4 or higher.
 *
 * Interfaces:
 *  - connect()
 *  - transactionStart()
 *  - transactionCommit()
 *  - transactionRollback()
 *  - getQuery()
 *  - setQuery()
 *
 * Each method returns instance of \stClass with mandatory fields:
 *  - status: boolean - true | false, presents if execution was successful
 *  - error: null | string - error message (if occurs) | null (no errors)
 *  - meta: array, mandatory includes time: float - method execution time in milliseconds
 *
 * Result object example:
 * object(stdClass)#5 (3) {
 *      ["status"] => bool(true)
 *      ["error"] => NULL
 *      ["meta"] => array(2) {
 *          ["rows_affected"] => int(1)
 *          ["time"] => float(0.002359151840209961)
 *      }
 * }
 *
 *
 * This is a base class for extending database model classes (children classes).
 * How to use:
 *
 * - Use connect method to create connection to database.
 *   Method execution result includes database connection handler for further use.
 *   It also sets default isolation level for all transactions (including default transaction) and prevents auto commit.
 *
 * - Use transactionStart to start transaction explicitly.
 *   Default lock resolution method would be "wait".
 *   Default read-write mode would be "writable".
 *
 * - Use transactionCommit to commit current transaction.
 *
 * - Use transactionRollback to rollback current transaction.
 *
 * - Use setQuery to fulfill queries that do not need to return any result (e.g. INSERT, UPDATE or DELETE).
 *   You can set data: array argument to set values for parametrized queries.
 *
 * - Use getQuery to fulfill queries when you expect some query result (e.g. SELECT).
 *   You can set data: array argument to set values for parametrized queries.
 *
 * - Use closeConnection to close current connection explicitly.
 *   Actually there is no need to do that because the connection will be destroyed automatically when PDO object is destroyed.
 */



namespace core\FDB;

use \PDO;
use \PDOException;

class FDB
{
    /**
     * Make connection to database
     * @param string $db_path - db path
     * @param string $db_user - username
     * @param string $db_pass - password
     * @param string $db_encode - encoding
     * @return stdClass - includes basic fields (status, error, meta) and handler - database connection handler
     */
    public function connect(string $db_path, string $db_user, string $db_pass, string $db_encode) : \stdClass
    {
        // set start timemark
        $t_start = microtime(true);

        // set result
        $result = new \stdClass();

        try {
            // create db connection
            $dbh = new PDO("firebird:dbname=" . $db_path . ";charset=" . $db_encode, $db_user, $db_pass, [ PDO\Firebird::TRANSACTION_ISOLATION_LEVEL => PDO\Firebird::READ_COMMITTED ]);

            // prevent auto commit
            $dbh->setAttribute(PDO::ATTR_AUTOCOMMIT, false);

            // fill result object
            $result->status = true;
            $result->handler = $dbh;
            $result->error = null;
            $result->meta = [ "time" => microtime(true) - $t_start ];

        } catch (PDOException $e) {

            // fill result object
            $result->status = false;
            $result->handler = null;
            $result->error = $e->getMessage();
            $result->meta = [ "time" => microtime(true) - $t_start ];
        }

        return $result;
    }


    /**
     * Starts transaction
     * @param \PDO $dbh - database connection handler
     * @return stdClass - includes basic fields (status, error, meta)
     */
    public function transactionStart(\PDO $dbh) : \stdClass
    {
        // set start timemark
        $t_start = microtime(true);

        // set result
        $result = new \stdClass();

        try {
            // start transaction
            $dbh->beginTransaction();

            // fill result object
            $result->status = true;
            $result->error = null;
            $result->meta = [ "time" => microtime(true) - $t_start ];

        } catch (PDOException $e) {

            // fill result object
            $result->status = false;
            $result->error = $e->getMessage();
            $result->meta = [ "time" => microtime(true) - $t_start ];
        }

        return $result;
    }


    /**
     * Commits transaction
     * @param \PDO $dbh - database connection handler
     * @return stdClass - includes basic fields (status, error, meta)
     */
    public function transactionCommit(\PDO $dbh) : \stdClass
    {
        // set start timemark
        $t_start = microtime(true);

        // set result
        $result = new \stdClass();

        try {
            // commit transaction
            $dbh->commit();

            // fill result object
            $result->status = true;
            $result->error = null;
            $result->meta = [ "time" => microtime(true) - $t_start ];

        } catch (PDOException $e) {

            // fill result object
            $result->status = false;
            $result->error = $e->getMessage();
            $result->meta = [ "time" => microtime(true) - $t_start ];
        }

        return $result;
    }


    /**
     * Rollbacks transaction
     * @param \PDO $dbh - database connection handler
     * @return stdClass - includes basic fields (status, error, meta)
     */
    public function transactionRollback(\PDO $dbh) : \stdClass
    {
        // set start timemark
        $t_start = microtime(true);

        // set result
        $result = new \stdClass();

        try {
            // rollback current transaction
            $dbh->rollback();

            // fill result object
            $result->status = true;
            $result->error = null;
            $result->meta = [ "time" => microtime(true) - $t_start ];

        } catch (PDOException $e) {

            // fill result object
            $result->status = false;
            $result->error = $e->getMessage();
            $result->meta = [ "time" => microtime(true) - $t_start ];
        }

        return $result;
    }


    /**
     * Get query method
     * @param \PDO $dbh - database connection handler
     * @param string $sql_st - SQL statement
     * @param array $data - parameters for query
     * @return stdClass - includes basic fields (status, error, meta (includes rows_fetched: int - number of fetched rows)) and result: array - assoc array with query results
     */
    public function getQuery(\PDO $dbh, string $sql_st, array $data=[]) : \stdClass
    {
        // set start timemark
        $t_start = microtime(true);

        // set result
        $result = new \stdClass();

        try {
            // if query has no parametrized values
            if(count($data) === 0) {
                $qwh = $dbh->query($sql_st);
            } else {
                $qwh = $dbh->prepare($sql_st);
                $qwh->execute($data);
            }

            // set query result
            $_result = [];

            // fill query result array
            while($row = $qwh->fetch(PDO::FETCH_ASSOC)) {
                $_result[] = $row;
            }

            // close cursor
            $qwh->closeCursor();

            // fill result object
            $result->status = true;
            $result->error = null;
            $result->result = $_result;
            $result->meta = [ "rows_fetched" => count($_result), "time" => microtime(true) - $t_start];

        } catch (PDOException $e) {

            // fill result object
            $result->status = false;
            $result->error = $e->getMessage();
            $result->result = null;
            $result->meta = [ "rows_fetched" => 0, "time" => microtime(true) - $t_start ];
        }

        return $result;
    }


    /**
     *
     * @param \PDO $dbh - database connection handler
     * @param string $sql_st - SQL statement
     * @param array $data - parameters for query
     * @return stdClass - includes basic fields (status, error, meta (includes rows_affected: int - number of affected rows))
     */
    public function setQuery(\PDO $dbh, string $sql_st, array $data=[]) : \stdClass
    {
        // set start timemark
        $t_start = microtime(true);

        // set result
        $result = new \stdClass();

        try {
            // if query has no parametrized values
            if(count($data) === 0) {
                $qwh = $dbh->query($sql_st);
            } else {
                $qwh = $dbh->prepare($sql_st);
                $qwh->execute($data);
            }

            // fill result object
            $result->status = true;
            $result->error = null;
            $result->meta = [ "rows_affected" => $qwh->rowCount(),  "time" => microtime(true) - $t_start ];

        } catch (PDOException $e) {

            // fill result object
            $result->status = false;
            $result->error = $e->getMessage();
            $result->meta = [ "rows_affected" => 0, "time" => microtime(true) - $t_start ];
        }

        return $result;
    }


    /**
     * Close connection
     * @param \PDO $dbh
     * @return \stdClass - includes basic fields (status, error, meta)
     */
    public function closeConnection(\PDO &$dbh) : \stdClass
    {
        // set start timemark
        $t_start = microtime(true);

        // set result
        $result = new \stdClass();

        try {
            // close connection explicitly
            $dbh = null;

            // fill result object
            $result->status = true;
            $result->error = null;
            $result->meta = [ "time" => microtime(true) - $t_start ];

        } catch (PDOException $e) {

            // fill result object
            $result->status = false;
            $result->error = $e->getMessage();
            $result->meta = [ "time" => microtime(true) - $t_start ];
        }

        return $result;
    }
}
