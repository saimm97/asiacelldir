<?php
namespace Asiacell\Avatar\Plugin\Metadata\Form;

/**
 * Class Image
 * @package Asiacell\Avatar\Plugin\Metadata\Form
 */
class Image
{
    /**
     * @var \Asiacell\Avatar\Model\Source\Validation\Image
     */
    protected $validImage;

    /**
     * Image constructor.
     * @param \Asiacell\Avatar\Model\Source\Validation\Image $validImage
     */
    public function __construct(
        \Asiacell\Avatar\Model\Source\Validation\Image $validImage
    ) {
        $this->validImage = $validImage;
    }

    /**
     * {@inheritdoc}
     *
     * @return ImageContentInterface|array|string|null
     */
    public function beforeExtractValue(\Magento\Customer\Model\Metadata\Form\Image $subject, $value)
    {
        $attrCode = $subject->getAttribute()->getAttributeCode();

        if ($this->validImage->isImageValid('tmp_name', $attrCode) === false) {
            $_FILES[$attrCode]['tmp_name'] = $_FILES[$attrCode]['tmp_name'];
            unset($_FILES[$attrCode]['tmp_name']);
        }

        return [$value];
    }
}
