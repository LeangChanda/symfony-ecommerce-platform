<?php

namespace AppBundle\Form;

use AppBundle\Entity\Review;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ReviewType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options)
    {
        $builder
            ->add('rating', ChoiceType::class, [
                'label' => 'Your rating',
                'placeholder' => 'Choose a rating',
                'choices' => [
                    '5 - Excellent' => 5,
                    '4 - Good' => 4,
                    '3 - Average' => 3,
                    '2 - Poor' => 2,
                    '1 - Terrible' => 1,
                ],
            ])
            ->add('title', TextType::class, [
                'label' => 'Title (optional)',
                'required' => false,
                'attr' => ['maxlength' => 100],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Your review (optional)',
                'required' => false,
                'attr' => ['rows' => 4, 'maxlength' => 2000],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults(['data_class' => Review::class]);
    }
}