@extends('admin.layouts.app')

@section('content')
<div class="p-6">
    <div class="mb-6 flex items-center gap-3">
        <a href="{{ route('admin.banners.index') }}" class="text-gray-400 hover:text-primary-600 transition-colors">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h1 class="text-2xl font-bold text-white">Nouvelle publicité</h1>
            <p class="text-gray-400">Affiche ou vidéo, sur l’accueil ou dans l’Immobilier</p>
        </div>
    </div>


    <form action="{{ route('admin.banners.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        @include('admin.banners._form', ['banner' => null])

        <div class="mt-6 flex justify-between items-center">
            <a href="{{ route('admin.banners.index') }}" class="px-6 py-3 bg-dark-300 text-white rounded-lg hover:bg-dark-400 transition-all shadow-md">
                <i class="fas fa-times mr-2"></i> Annuler
            </a>
            <button type="submit" class="px-8 py-3 bg-gradient-to-r from-primary-500 to-primary-600 text-white rounded-lg hover:from-primary-600 hover:to-primary-700 transition-all shadow-lg">
                <i class="fas fa-save mr-2"></i> Créer la publicité
            </button>
        </div>
    </form>
</div>
@endsection
