<?php
namespace App\Form;

use App\Entity\Article;
use App\Entity\Category;
use App\Entity\Tag;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ArticleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de l’article',
                'attr' => ['placeholder' => 'Titre de l’article']
            ])

            ->add('content', TextareaType::class, [
                'label' => 'Contenu du livre',
                'help' => 'Astuce : utilisez « ## Titre » pour créer un chapitre et « > Citation » pour une mise en exergue. Les pages se découpent automatiquement.',
                'attr' => [
                    'placeholder' => "## Chapitre I — Ouverture\n\nÉcrivez votre texte ici…",
                    'rows' => 14
                ]
            ])

            ->add('image', FileType::class, [
                'label' => 'Image de l’article',
                'mapped' => false,
                'required' => false,
                'help' => 'JPEG, PNG ou WebP, 4 Mo maximum.',
                'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
                'constraints' => [new Image(maxSize: '4M', extensions: ['jpg', 'jpeg', 'png', 'webp'], maxWidth: 6000, maxHeight: 6000)],
            ])
            ->add('removeImage', CheckboxType::class, [
                'label' => 'Retirer l’image actuelle',
                'mapped' => false,
                'required' => false,
            ])

            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'placeholder' => 'Choisir une catégorie',
                'required' => false,
            ])

            ->add('tags', EntityType::class, [
                'class' => Tag::class,
                'choice_label' => 'name',
                'multiple' => true,
                'expanded' => false,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Article::class,
        ]);
    }
}
