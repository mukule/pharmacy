<?php

namespace App\Libraries;

use RuntimeException;

/** A business-rule failure whose message is safe to show to the user. */
class StockException extends RuntimeException
{
}
