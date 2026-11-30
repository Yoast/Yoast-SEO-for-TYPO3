import { AnalysisWebWorker } from "yoastseo";
import getResearcher from "yoastseo/researcher";

self.onmessage = ( event ) => {
  const Researcher = getResearcher( event.data.language );
  const researcher = new Researcher();
  const worker = new AnalysisWebWorker( self, researcher );
  worker.register();
};
