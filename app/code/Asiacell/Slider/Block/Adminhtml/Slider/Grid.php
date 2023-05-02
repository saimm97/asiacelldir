<?php
namespace Asiacell\Slider\Block\Adminhtml\Slider;

class Grid extends \Magento\Backend\Block\Widget\Grid\Extended
{
    /**
     * @var \Magento\Framework\Module\Manager
     */
    protected $moduleManager;

    /**
     * @var \Asiacell\Slider\Model\SliderFactory
     */
    protected $_sliderFactory;

    /**
     * @var \Asiacell\Slider\Model\Status
     */
    protected $_status;

    /**
     * @param \Magento\Backend\Block\Template\Context $context
     * @param \Magento\Backend\Helper\Data $backendHelper
     * @param \Asiacell\Slider\Model\sliderFactory $SliderFactory
     * @param \Asiacell\Slider\Model\Status $status
     * @param \Magento\Framework\Module\Manager $moduleManager
     * @param array $data
     *
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        \Magento\Backend\Helper\Data $backendHelper,
        \Asiacell\Slider\Model\SliderFactory $SliderFactory,
        \Asiacell\Slider\Model\Status $status,
        \Magento\Framework\Module\Manager $moduleManager,
        array $data = []
    ) {
        $this->_sliderFactory = $SliderFactory;
        $this->_status = $status;
        $this->moduleManager = $moduleManager;
        parent::__construct($context, $backendHelper, $data);
    }

    /**
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();
        $this->setId('postGrid');
        $this->setDefaultSort('id');
        $this->setDefaultDir('DESC');
        $this->setSaveParametersInSession(true);
        $this->setUseAjax(false);
        $this->setVarNameFilter('post_filter');
    }

    /**
     * @return $this
     */
    protected function _prepareCollection()
    {
        $collection = $this->_sliderFactory->create()->getCollection();
        $this->setCollection($collection);

        parent::_prepareCollection();

        return $this;
    }

    /**
     * @return $this
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    protected function _prepareColumns()
    {
        $this->addColumn(
            'id',
            [
                'header' => __('ID'),
                'type' => 'number',
                'index' => 'id',
                'header_css_class' => 'col-id',
                'column_css_class' => 'col-id'
            ]
        );

        $this->addColumn(
            'status',
            [
                'header' => __('Status'),
                'index' => 'status',
                'type' => 'options',
                'options' => $this->_status->getOptionArray()
            ]
        );  
        
		$this->addColumn(
			'image',
			[
				'header' => __('Slider Image'),
                'index' => 'image',
				'renderer'  => '\Asiacell\Slider\Block\Adminhtml\Slider\Grid\Renderer\Image',
			]
		);
		
		$this->addColumn(
			'mobile_image',
			[
				'header' => __('Slider Mobile Image'),
                'index' => 'mobile_image',
				'renderer'  => '\Asiacell\Slider\Block\Adminhtml\Slider\Grid\Renderer\MobileImage',
			]
		);

        $this->addColumn(
            'sort_order',
            [
                'header' => __('Sort Order'),
                'index' => 'sort_order',
            ]
        );

        $this->addColumn(
            'store_id',
            [
                'header' => __('Store Id'),
                'index' => 'store_id',
            ]
        );
        
        $this->addColumn(
			'banner_link',
			[
				'header' => __('Banner Link'),
                'index' => 'banner_link',
			]
		);
		
       $this->addColumn(
           'edit',
           [
               'header' => __('Edit'),
               'type' => 'action',
               'getter' => 'getId',
               'actions' => [
                   [
                       'caption' => __('Edit'),
                       'url' => [
                           'base' => '*/*/edit'
                       ],
                       'field' => 'id'
                   ]
               ],
               'filter' => false,
               'sortable' => false,
               'index' => 'stores',
               'header_css_class' => 'col-action',
               'column_css_class' => 'col-action'
           ]
       );			
		
        $block = $this->getLayout()->getBlock('grid.bottom.links');
        if ($block) {
            $this->setChild('grid.bottom.links', $block);
        }

        return parent::_prepareColumns();
    }
	
    /**
     * @return $this
     */
    protected function _prepareMassaction()
    {
        $this->setMassactionIdField('id');
        $this->getMassactionBlock()->setFormFieldName('slider');
        $this->getMassactionBlock()->addItem(
            'delete',
            [
                'label' => __('Delete'),
                'url' => $this->getUrl('slider/slider/massDelete'),
                'confirm' => __('Are you sure you want to delete this header icon?')
            ]
        );
        return $this;
    }	

    /**
     * @return string
     */
    public function getGridUrl()
    {
        return $this->getUrl('slider/slider/index', ['_current' => true]);
    }

    /**
     * @param \Asiacell\Slider\Model\slider|\Magento\Framework\Object $row
     * @return string
     */
    public function getRowUrl($row)
    {
        return $this->getUrl(
            'slider/slider/edit',
            ['id' => $row->getId()]
        );
		
    }
}