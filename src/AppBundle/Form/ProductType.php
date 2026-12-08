<?php

namespace AppBundle\Form;

use AppBundle\Entity\Brand;
use AppBundle\Entity\Category;
use AppBundle\Entity\Product;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Image;

class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Product name'])
            ->add('sku', TextType::class, [
                'label' => 'SKU',
                'attr' => ['autocapitalize' => 'characters'],
            ])
            ->add('category', EntityType::class, [
                'class' => Category::class,
                'label' => 'Category',
                'placeholder' => 'Choose a category',
                'choice_label' => function (Category $category) {
                    return $category->getName() . ($category->isActive() ? '' : ' (inactive)');
                },
                'query_builder' => function (EntityRepository $repository) {
                    return $repository->createQueryBuilder('c')->orderBy('c.name', 'ASC');
                },
            ])
            ->add('brand', EntityType::class, [
                'class' => Brand::class,
                'label' => 'Brand',
                'required' => false,
                'placeholder' => 'No brand',
                'choice_label' => function (Brand $brand) {
                    return $brand->getName() . ($brand->isActive() ? '' : ' (inactive)');
                },
                'query_builder' => function (EntityRepository $repository) {
                    return $repository->createQueryBuilder('b')->orderBy('b.name', 'ASC');
                },
            ])
            ->add('shortDescription', TextType::class, [
                'label' => 'Short description',
                'required' => false,
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Full description',
                'required' => false,
                'attr' => ['rows' => 6],
            ])
            ->add('price', NumberType::class, [
                'label' => 'Price',
                'scale' => 2,
                'attr' => ['inputmode' => 'decimal'],
                'invalid_message' => 'Please enter a valid price, for example 19.99.',
            ])
            ->add('salePrice', NumberType::class, [
                'label' => 'Sale price (optional)',
                'required' => false,
                'scale' => 2,
                'attr' => ['inputmode' => 'decimal'],
                'invalid_message' => 'Please enter a valid price, for example 14.99.',
            ])
            ->add('status', ChoiceType::class, [
                'label' => 'Status',
                'choices' => Product::statusChoices(),
            ])
            ->add('inventory', InventoryType::class, ['label' => false])
            ->add('newImages', FileType::class, [
                'label' => 'Add images (JPEG, PNG or WebP, up to 2 MB each)',
                'mapped' => false,
                'required' => false,
                'multiple' => true,
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [
                    new Count([
                        'max' => Product::MAX_IMAGES,
                        'maxMessage' => 'You can upload at most {{ limit }} images at once.',
                    ]),
                    new All([
                        new Image([
                            'mimeTypes' => ['image/jpeg', 'image/png', 'image/webp'],
                            'mimeTypesMessage' => 'Only JPEG, PNG and WebP images are allowed.',
                            'maxSize' => '2M',
                            'maxSizeMessage' => 'An image is too large ({{ size }} {{ suffix }}). The maximum is {{ limit }} {{ suffix }}.',
                            'maxWidth' => 6000,
                            'maxHeight' => 6000,
                            'minWidth' => 200,
                            'minHeight' => 200,
                        ]),
                    ]),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(['data_class' => Product::class]);
    }
}