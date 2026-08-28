<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

// DatabaseTruncation, not RefreshDatabase: SearchTest and ReplaceTest assert on
// notes_fulltext, MySQL's InnoDB full-text index, and InnoDB only makes a row
// visible to a MATCH ... AGAINST search once its transaction commits. RefreshDatabase
// wraps every test in a transaction it rolls back, so a note inserted mid-test would
// never be found by search -- and mixing the two strategies across files is worse:
// DatabaseTruncation's commits would leak rows into whatever RefreshDatabase test
// runs next, since nothing rolls them back. One strategy for the whole suite avoids
// that, at the cost of a real TRUNCATE between tests instead of a fast rollback.
pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}
