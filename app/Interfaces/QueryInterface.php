<?php

namespace App\Interfaces;

/**
 * Interface QueryInterface
 *
 * @package App\Interfaces
 * @since   0.2
 */
interface QueryInterface
{
    /**
     * Where logic of query
     *
     * @param string          $key      Key which need to find
     * @param bool|string|int $value    Value which need to check (by default true)
     * @param bool|string|int $operator It may be one from list [-,=,>,<]
     *
     * @return \App\Interfaces\QueryInterface
     * @throws \App\Exceptions\QueryException
     * @since 1.0.0
     */
    public function where(string $key, $operator = '=', $value = null): QueryInterface;

    /**
     * Setter for write/update queries
     *
     * @param string          $key   Key which need to find
     * @param bool|string|int $value Value which need to check (by default true)
     *
     * @return \App\Interfaces\QueryInterface
     * @throws \App\Exceptions\QueryException
     * @since 1.1
     */
    public function equal(string $key, $value = null): QueryInterface;

    /**
     * Append additional operations
     *
     * @param string $operations
     *
     * @return \App\Interfaces\QueryInterface
     *
     * @since 1.0.0
     */
    public function operations(string $operations): QueryInterface;

    /**
     * Append tag to query (it should be at end)
     *
     * @param string $name
     *
     * @return \App\Interfaces\QueryInterface
     *
     * @since 1.0.0
     */
    public function tag(string $name): QueryInterface;

    /**
     * Append to array yet another attribute of query
     *
     * @param string $word
     *
     * @return \App\Interfaces\QueryInterface
     */
    public function add(string $word): QueryInterface;

    /**
     * Get attributes array of current query
     *
     * @return array
     */
    public function getAttributes(): array;

    /**
     * Set array of attributes
     *
     * @param array $attributes
     *
     * @return \App\Interfaces\QueryInterface
     * @since 0.7
     */
    public function setAttributes(array $attributes): QueryInterface;

    /**
     * Get endpoint of current query
     *
     * @return string|null
     */
    public function getEndpoint(): ?string;

    /**
     * Set endpoint of query
     *
     * @param string $endpoint
     *
     * @return \App\Interfaces\QueryInterface
     * @since 0.7
     */
    public function setEndpoint(string $endpoint): QueryInterface;

    /**
     * Build body of query
     *
     * @return array
     * @throws \App\Exceptions\QueryException
     */
    public function getQuery(): array;
}
