<?php

declare(strict_types=1);

namespace Awazira\Pdf;

/**
 * What happens to the layers of copied pages (awz_layer_policy).
 */
enum LayerPolicy: int
{
    /** A layer joins the layer of the target with the same name; the default. */
    case MergeByName = 0;

    /** Every copied layer stays a layer of its own, also when a name repeats. */
    case KeepSeparate = 1;
}
