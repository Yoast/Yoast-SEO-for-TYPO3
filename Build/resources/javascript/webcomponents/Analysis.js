import React, {useEffect, useState} from 'react';
import {ContentAnalysis as YoastContentAnalysis} from '@yoast/analysis-report';
import LoadingSpinner from "./LoadingSpinner";

const MARKER_CHANGE_EVENT = 'yoast-marker-change';

const Analysis = ({analysis, marksButtonStatus = 'hidden'}) => {
    const [activeMarker, setActiveMarker] = useState('');

    // Only one marker can be active across all analysis components
    useEffect(() => {
        const listener = (event) => setActiveMarker(event.detail.active ? event.detail.id : '');
        document.addEventListener(MARKER_CHANGE_EVENT, listener);
        return () => document.removeEventListener(MARKER_CHANGE_EVENT, listener);
    }, []);

    if (!analysis) {
        return <LoadingSpinner/>
    }

    const {
        errorsResults,
        improvementsResults,
        goodResults,
        considerationsResults,
        problemsResults,
    } = analysis;

    const onMarkButtonClick = (id) => {
        document.dispatchEvent(new CustomEvent(MARKER_CHANGE_EVENT, {
            detail: {id, active: id !== activeMarker},
        }));
    };

    return <YoastContentAnalysis
        problemsResults={problemsResults}
        improvementsResults={improvementsResults}
        goodResults={goodResults}
        considerationsResults={considerationsResults}
        errorsResults={errorsResults}
        marksButtonStatus={marksButtonStatus}
        activeMarker={activeMarker}
        onMarkButtonClick={onMarkButtonClick}
    />
}

export default Analysis;
