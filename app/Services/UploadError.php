<?php

namespace App\Services;

use RuntimeException;

/** A photo the admin needs to fix; the message is shown to them as it is. */
class UploadError extends RuntimeException {}
