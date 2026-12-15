<?php
/**
 * Przekroczony limit (dzienny tokenów albo zapytań z jednego IP).
 *
 * @package Bajtownia_AI
 */

namespace Bajtownia\AI;

defined( 'ABSPATH' ) || exit;

class LimitException extends \RuntimeException {}
