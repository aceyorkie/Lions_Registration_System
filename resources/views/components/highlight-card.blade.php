@props(['icon', 'title', 'featured' => false])

<article @class(['highlight-card', 'highlight-card--featured' => $featured])>
    <span class="highlight-card__icon"><x-icon :name="$icon" :size="22" /></span>
    <h3 class="highlight-card__title">{{ $title }}</h3>
    <p class="highlight-card__text">{{ $slot }}</p>
</article>
