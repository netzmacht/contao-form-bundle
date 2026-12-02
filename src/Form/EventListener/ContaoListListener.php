<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form\EventListener;

use Contao\StringUtil;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

use function array_values;
use function is_array;
use function is_string;

/**
 * Adjusts the data of a collection to the lists stored by Contao.
 *
 * A serialized value, e.g. of a record, is deserialized before the collection creates its entries. The submitted list
 * is reindexed like Contao does after empty entries are removed.
 */
final class ContaoListListener
{
    /**
     * Register the listener for the collection.
     *
     * @param FormBuilderInterface $builder The builder of the collection.
     */
    public static function register(FormBuilderInterface $builder): void
    {
        $listener = new self();

        // Before the ResizeFormListener creates the entries
        $builder->addEventListener(FormEvents::PRE_SET_DATA, $listener->deserialize(...), 10);
        // After the ResizeFormListener removed the empty entries
        $builder->addEventListener(FormEvents::SUBMIT, $listener->reindex(...), 0);
    }

    public function deserialize(FormEvent $event): void
    {
        $data = $event->getData();
        if (! is_string($data)) {
            return;
        }

        $event->setData($data === '' ? [] : StringUtil::deserialize($data, true));
    }

    public function reindex(FormEvent $event): void
    {
        $data = $event->getData();
        if (! is_array($data)) {
            return;
        }

        $event->setData(array_values($data));
    }
}
