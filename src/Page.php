<?php

declare(strict_types=1);

namespace Awazira\Pdf;

use Awazira\Pdf\Exception\AwaziraPdfException;

/**
 * A run of pages with one size, margins, header and footer.
 *
 * Content that does not fit continues on more pages of the same kind.
 */
final class Page extends Element
{
    /** @var array<string, Column> */
    private array $columns = [];

    /**
     * Returns the column that holds the content.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function content(): Column
    {
        return $this->columns['content'] ??= $this->child(Column::class, 'awz_page_content', $this->live());
    }

    /**
     * Returns the column that repeats at the top of every page of the run.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function header(): Column
    {
        return $this->columns['header'] ??= $this->child(Column::class, 'awz_page_header', $this->live());
    }

    /**
     * Returns the column that repeats at the bottom of every page of the run.
     *
     * @throws AwaziraPdfException When the call fails.
     */
    public function footer(): Column
    {
        return $this->columns['footer'] ??= $this->child(Column::class, 'awz_page_footer', $this->live());
    }
}
