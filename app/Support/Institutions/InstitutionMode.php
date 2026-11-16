<?php

namespace App\Support\Institutions;

/**
 * How Eloquent reads and writes of institution-scoped models are filtered (ADR-041, contract D18).
 *
 * - Unrestricted: no filter (guests, console, jobs without context, a national admin viewing all institutions).
 * - Member: restricted to the signed-in member's own institution; writes are fenced to it.
 * - National: a national admin viewing one institution; reads are filtered, writes are not fenced.
 * - Closed: fail-closed for a non-national user without an institution; no scoped row is visible.
 */
enum InstitutionMode: string
{
    case Unrestricted = 'unrestricted';
    case Member = 'member';
    case National = 'national';
    case Closed = 'closed';
}
