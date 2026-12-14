<?php

namespace Modules\Wiki\Knowledge;

/**
 * Contract every knowledge-base provider must implement.
 * Core code talks only through this interface.
 */
interface KnowledgeProvider
{
    /**
     * Stable id used in team settings (e.g. "outline").
     *
     * @return string
     */
    public function id();

    /**
     * Human label for the admin UI.
     *
     * @return string
     */
    public function label();

    /**
     * Whether this provider can create a customer-facing share link.
     *
     * @return bool
     */
    public function supportsCustomerLink();

    /**
     * Whether customer shares can set an automatic expiry (days).
     *
     * @return bool
     */
    public function supportsShareExpiry();

    /**
     * Untested / community-validated provider.
     *
     * @return bool
     */
    public function isBeta();

    /**
     * Short admin note (credential format, EE, untested). Empty when stable.
     *
     * @return string
     */
    public function maturityNote();

    /**
     * Probe URL + service-account key (e.g. Outline auth.info).
     *
     * @param string $baseUrl
     * @param string $apiKey
     * @return array{ok:bool, message:string}
     */
    public function testConnection($baseUrl, #[\SensitiveParameter] $apiKey);

    /**
     * Fulltext search with a team service-account key.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $query
     * @return array{hits: array<int, array{id:string,title:string,collection:?string,snippet:string,url:string}>, error:?string}
     */
    public function search($baseUrl, #[\SensitiveParameter] $teamApiKey, $query);

    /**
     * Read a document body with a team key.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $documentId
     * @return array{id:string,title:string,text:string,url:string}|array{error:string}
     */
    public function read($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId);

    /**
     * Collections and documents the team key may edit.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @return array{nodes: array<int, array{id:string,parent_id:?string,title:string,type:string}>, error:?string}
     */
    public function writableTree($baseUrl, #[\SensitiveParameter] $teamApiKey);

    /**
     * Whether the key can edit at least one collection, without listing documents.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @return bool
     */
    public function hasWritableCollection($baseUrl, #[\SensitiveParameter] $teamApiKey);

    /**
     * Whether the team key may create a child at this place.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $placeType collection|document
     * @param string $placeId
     * @return bool
     */
    public function canWritePlace($baseUrl, #[\SensitiveParameter] $teamApiKey, $placeType, $placeId);

    /**
     * Whether this provider supports creating unpublished drafts separately from published pages.
     *
     * @return bool
     */
    public function supportsUnpublishedDraft();

    /**
     * Editor dialect and capabilities for creating documents from tickets.
     *
     * @return array{flavor:string,content_format:string,features:array<string,bool>}
     */
    public function draftEditorSpec();

    /**
     * Create a draft or published document.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param array{title:string,text:string,collection_id:?string,parent_document_id:?string,publish?:bool} $draft
     * @return array{id:string,title:string,url:string}|array{error:string}
     */
    public function createDraft($baseUrl, #[\SensitiveParameter] $teamApiKey, array $draft);

    /**
     * Active published share for a document, if any (not expired).
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $documentId
     * @return array{url:string,expires_at:?string,allow_indexing:bool,id:string}|null|array{error:string}
     */
    public function findActiveShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId);

    /**
     * Whether this team key is allowed to create/publish a customer share for the document.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $documentId
     * @return bool
     */
    public function canCreateShare($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId);

    /**
     * Optional customer share. Providers that cannot share return an error.
     * Creating MUST NOT alter an already-active share; callers should use findActiveShare first.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $documentId
     * @param array{days:int} $options
     * @return array{url:string,expires_at:?string,created:bool,allow_indexing:bool}|array{error:string}
     */
    public function customerLink($baseUrl, #[\SensitiveParameter] $teamApiKey, $documentId, array $options);

    /**
     * Render a document body to safe HTML for the ticket reader.
     *
     * @param string $markdown
     * @return string
     */
    public function renderHtml($markdown);

    /**
     * CSS class applied to the reader body (e.g. wiki-provider-outline).
     *
     * @return string
     */
    public function readerCssClass();
}
