<?php

namespace Mavorion\LaravelPdf;

class PdfMetadata
{
    /** @var string|null */
    public $title;

    /** @var string|null */
    public $author;

    /** @var string|null */
    public $subject;

    /** @var string|null */
    public $keywords;

    /** @var string|null */
    public $creator;

    /** @var string|null */
    public $creationDate;

    public function __construct(
        $title = null,
        $author = null,
        $subject = null,
        $keywords = null,
        $creator = null,
        $creationDate = null
    ) {
        $this->title = $title;
        $this->author = $author;
        $this->subject = $subject;
        $this->keywords = $keywords;
        $this->creator = $creator;
        $this->creationDate = $creationDate;
    }

    /**
     * @return bool
     */
    public function isEmpty()
    {
        return $this->title === null
            && $this->author === null
            && $this->subject === null
            && $this->keywords === null
            && $this->creator === null
            && $this->creationDate === null;
    }
}
