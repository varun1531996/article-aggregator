<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\Article;

class FetchArticles extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fetch-articles';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting continuous fetch...');
        while (true) {
            try {
                $this->getFromNewsAPI();
                $this->getFromNYTimeAPI();
                $this->getFromGuardianAPI();
                $this->info('Articles fetched successfully at ' . now());
            } catch (\Exception $e) {
                $this->error('Error fetching articles: ' . $e->getMessage());
            }
            sleep(5);
        }
    }

    private function getFromNewsAPI()
    {
        $apiKey = env('NEWSAPI_KEY');
        $response = Http::get("https://newsapi.org/v2/everything?q=bitcoin&apiKey={$apiKey}");
        $articles = $response->json()['articles'] ?? [];

        foreach ($articles as $item) {
            if (empty($item['author'])) continue;

            Article::updateOrCreate(
                ['url' => $item['url']],
                [
                    'author' => $item['author'],
                    'title' => $item['title'] ?? '',
                    'content' => $item['content'] ?? '',
                    'urlToImage' => $item['urlToImage'] ?? '',
                    'description' => $item['description'] ?? '',
                    'publishedAt' => $item['publishedAt'] ?? '',
                    'source' => 'NewsAPI',
                    'category' => $item['source']['name'] ?? ''
                ]
            );
        }
    }

    private function getFromNYTimeAPI()
    {
        $apiKey = env('NYTIMEAPI_KEY');
        $response = Http::withoutVerifying()->get("https://api.nytimes.com/svc/topstories/v2/home.json?api-key={$apiKey}");
        $results = $response->json()['results'] ?? [];

        foreach ($results as $item) {
            if (empty($item['byline'])) continue;

            Article::updateOrCreate(
                ['url' => $item['url']],
                [
                    'author' => $item['byline'],
                    'title' => $item['title'] ?? '',
                    'content' => $item['abstract'] ?? '',
                    'urlToImage' => $item['multimedia'][0]['url'] ?? '',
                    'description' => $item['abstract'] ?? '',
                    'publishedAt' => $item['published_date'] ?? '',
                    'source' => 'NYTimes',
                    'category' => $item['section'] ?? ''
                ]
            );
        }
    }

    private function getFromGuardianAPI()
    {
        $apiKey = env('GUARDIANAPI_KEY');
        $page = 1;
        $hasMore = true;

        while ($hasMore) {
            $response = Http::get("https://content.guardianapis.com/search", [
                'api-key' => $apiKey,
                'page' => $page,
                'page-size' => 10,
                'show-fields' => 'thumbnail,bodyText,byline',
            ]);

            $data = $response->json();
            $results = $data['response']['results'] ?? [];

            foreach ($results as $item) {
                $author = $item['fields']['byline'] ?? $item['sectionName'] ?? '';
                if (empty($author)) continue;

                Article::updateOrCreate(
                    ['url' => $item['webUrl']],
                    [
                        'author' => $author,
                        'title' => $item['webTitle'] ?? '',
                        'content' => $item['fields']['bodyText'] ?? '',
                        'urlToImage' => $item['fields']['thumbnail'] ?? '',
                        'description' => $item['webTitle'] ?? '',
                        'publishedAt' => $item['webPublicationDate'] ?? '',
                        'source' => 'The Guardian',
                        'category' => $item['sectionName'] ?? ''
                    ]
                );
            }

            $page++;
            $hasMore = $page <= ($data['response']['pages'] ?? 0);
            if ($page > 3) break;
        }
    }
}
